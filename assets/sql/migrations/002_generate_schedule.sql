create or replace function generate_schedule(
    p_start date,
    p_stop date,
    p_repeat_offsets integer[],
    p_repeat_period integer,
    p_repeat_start date,
    p_specific_date date[],
    p_schedule_type schedule_type
)
    returns date[]
    language sql
    stable
as
$$
with recursive
    sch as (
        select
            p_repeat_offsets as repeat_offsets,
            p_repeat_period as repeat_period,
            p_repeat_start as repeat_start,
            p_specific_date as specific_date,
            p_schedule_type as schedule_type
    ),
    cfg0 as (
        select
            unnest(repeat_offsets) as repeat_offset,
            repeat_start as repeat_start,
            7 as max_date_field_value,
            'week' as date_field,
            make_interval(weeks => repeat_period) as period_interval,
            make_interval(weeks => 1) as one_interval
        from sch
        where schedule_type = 'DAY_OF_WEEK'
        union all
        select
            unnest(repeat_offsets) as repeat_offset,
            repeat_start as repeat_start,
            31 as max_date_field_value,
            'month' as date_field,
            make_interval(months => repeat_period) as period_interval,
            make_interval(months => 1) as one_interval
        from sch
        where schedule_type = 'DAY_OF_MONTH'
    ),
    cfg1 as (
        select distinct
            coalesce(gs.v, repeat_offset) as repeat_offset,
            repeat_start,
            date_field,
            period_interval,
            one_interval
        from cfg0
                 left join lateral generate_series(1, max_date_field_value, 1) as gs(v) on repeat_offset = 0
    ),
    cfg as (
        select
                    row_number() over (order by repeat_offset) as cfg_id,
                    *
        from cfg1
    ),
    seq0 as (
        select
            cfg_id,
            repeat_offset,
            repeat_start,
            date_field,
            period_interval,
            one_interval,
            repeat_start as seq_date,
            1 as seq_id
        from cfg
        union all
        select
            p.cfg_id,
            repeat_offset,
            p.repeat_start,
            p.date_field,
            p.period_interval,
            p.one_interval,
            cast(p.seq_date + p.period_interval as date) as seq_date,
            p.seq_id + 1 as seq_id
        from seq0 p
        where p.seq_date < p_stop
    ),
    seq as (
        select repeat_start, repeat_offset, date_field, one_interval, seq_date
        from seq0
        order by cfg_id, seq_id
    ),
    proposed_repeat as (
        select
            seq.*,
            case
                when repeat_offset > 0 then
                    cast(date_trunc(date_field, seq_date) + make_interval(days := repeat_offset - 1) as date)
                when repeat_offset < 0 then
                    cast(date_trunc(date_field, seq_date + one_interval) + make_interval(days := repeat_offset) as date)
                end as proposed_value,
            cast(date_trunc(date_field, seq_date) as date) lower_bound,
            cast(date_trunc(date_field, seq_date) + one_interval  - interval '1' day as date) upper_bound
        from seq
    ),
    proposed_specific as (
        select unnest(sch.specific_date) specific_date
        from sch
        where sch.schedule_type = 'SPECIFIC_DATE'
    ),
    proposed as (
        select proposed_value
        from proposed_repeat
        where proposed_value between lower_bound and upper_bound and proposed_value >= repeat_start
        union all
        select specific_date
        from proposed_specific
    )
select coalesce(
               array_agg(distinct proposed_value order by proposed_value),
               '{}'::date[]
       )
from proposed
where proposed_value between p_start
          and (p_stop - interval '1 day')::date
$$;
