truncate person cascade;

insert into person (person_id, name, email, password)
values
    (0, 'admin', 'admin@prdni.si', '$2y$10$UIZ8Oc5LxTGjpKWPF2/Uz.O2Up02jm5zlEP2.hGa.SMSz3ZR0MHy.'),  -- pass123
    (1, 'user1', 'user1@prdni.si', '$2y$10$UIZ8Oc5LxTGjpKWPF2/Uz.O2Up02jm5zlEP2.hGa.SMSz3ZR0MHy.'),  -- pass123
    (2, 'user2', 'user2@prdni.si', '$2y$10$UIZ8Oc5LxTGjpKWPF2/Uz.O2Up02jm5zlEP2.hGa.SMSz3ZR0MHy.');  -- pass123

insert into home (
    home_id, key, name, description, tags, created_by, created_at
) values
    (0, 'root', 'Root home', 'This is a master template for home.', array[]::slug[], 0, now());

truncate schedule cascade ;

insert into schedule (repeat_offsets, repeat_period, repeat_start, schedule_type)
values
    (array[1,7,32,-1,-2],1,'2026-01-01','DAY_OF_MONTH'),
    (array[1,3,7],2,'2026-03-01','DAY_OF_WEEK'),
    (array[0],1,'2026-04-01','DAY_OF_WEEK')
-- ,
-- (array[0],1,'2026-03-01','DAY_OF_WEEK')
;
insert into schedule (specific_date, schedule_type)
values
    (array [date '2026-03-03', date '2026-06-06'], 'SPECIFIC_DATE');

select s.schedule_id, unnest(generate_schedule('2026-03-01', '2026-12-01', s.repeat_offsets, s.repeat_period, s.repeat_start, s.specific_date, s.schedule_type))
from schedule s