create domain slug as varchar(64)
    check (value ~ '^[a-z][a-z0-9-]{1,63}$');

create type schedule_type as enum (
    'DAY_OF_MONTH',
    'DAY_OF_WEEK',
    'SPECIFIC_DATE'
    );

create table revoked_token
(
    revoked_token_id serial primary key,
    string           varchar(2000) not null,
    expiration       timestamp not null,

    constraint uq_revoked_token_string unique (string)
);

create table person
(
    person_id serial primary key,

    name      varchar(200) not null,
    email     varchar(200) not null,
    password  varchar(200) not null,

    constraint uq_person_email unique (email)
);

create table home
(
    home_id     serial primary key,

    key         slug      not null,
    name        text      not null,
    description text,
    tags        slug[]    not null default '{}',

    created_by  integer   not null references person (person_id),
    created_at  timestamp not null,

    constraint uq_home_key unique (key)
);

create table home_owner
(
    person_id integer not null references person (person_id),
    home_id   integer not null references home (home_id),

    primary key (person_id, home_id)
);

create table action
(
    action_id   serial primary key,
    home_id     integer   not null references home (home_id),

    key         slug      not null,
    name        text      not null,
    description text,
    tags        slug[]    not null default '{}',

    created_by  integer   not null references person (person_id),
    created_at  timestamp not null,

    constraint uq_action_home_key unique (home_id, key)
);

create table location
(
    location_id serial primary key,
    home_id     integer   not null references home (home_id),

    key         slug      not null,
    name        text      not null,
    description text,
    tags        slug[]    not null default '{}',

    created_by  integer   not null references person (person_id),
    created_at  timestamp not null,

    constraint uq_location_home_key unique (home_id, key)
);

create table subject
(
    subject_id  serial primary key,
    home_id     integer   not null references home (home_id),

    key         slug      not null,
    name        text      not null,
    description text,
    tags        slug[]    not null default '{}',

    created_by  integer   not null references person (person_id),
    created_at  timestamp not null,

    location_id integer   not null references location (location_id),

    constraint uq_subject_home_key unique (home_id, key)
);

create table schedule
(
    schedule_id    serial primary key,

    repeat_offsets integer[],
    repeat_period  integer,
    repeat_start   date,

    specific_date  date[],

    schedule_type  schedule_type
);

create table chore_schedule
(
    chore_schedule_id serial primary key,

    action_id         integer   not null references action (action_id),
    subject_id        integer   not null references subject (subject_id),
    schedule_id       integer   not null references schedule (schedule_id) on delete cascade,

    created_by        integer   not null references person (person_id),
    created_at        timestamp not null,

    constraint uq_chore_schedule_schedule_id unique (schedule_id)
);

create table chore
(
    chore_id          serial primary key,

    created_at        timestamp not null,
    created_by        integer   not null references person (person_id),

    action_id         integer   not null references action (action_id),
    subject_id        integer   not null references subject (subject_id),

    due_date          date      not null,

    assigned_to       integer references person (person_id),

    chore_schedule_id integer references chore_schedule (chore_schedule_id)
);

create table chore_list
(
    chore_list_id serial primary key,
    home_id       integer   not null references home (home_id),

    key           slug      not null,
    name          text      not null,
    description   text,
    tags          slug[]    not null default '{}',

    created_by    integer   not null references person (person_id),
    created_at    timestamp not null,

    due_date      date      not null,

    constraint uq_chore_list_home_key unique (home_id, key)
);

create table chore_list_owner
(
    chore_list_id integer not null references chore_list (chore_list_id),
    person_id     integer not null references person (person_id),

    primary key (chore_list_id, person_id)
);

create table chore_list_item
(
    chore_list_id integer not null references chore_list (chore_list_id) on delete cascade,
    chore_id      integer not null references chore (chore_id) on delete cascade,

    primary key (chore_list_id, chore_id)
);

create index ix_action_home_id on action (home_id);
create index ix_location_home_id on location (home_id);
create index ix_subject_home_id on subject (home_id);
create index ix_subject_location_id on subject (location_id);
create index ix_chore_action_id on chore (action_id);
create index ix_chore_subject_id on chore (subject_id);
create index ix_chore_assigned_to on chore (assigned_to);
create index ix_chore_chore_schedule_id on chore (chore_schedule_id);
create index ix_chore_list_home_id on chore_list (home_id);
