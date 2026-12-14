create database if not exists unibooks;
use unibooks;

create table if not exists books (
    book_id int auto_increment primary key,
    title varchar(150) not null,
    subject varchar(100) not null,
    material_type enum('Textbook', 'Study Notes') not null,
    book_condition enum('New', 'Good', 'Fair') not null,
    owner_name varchar(100) not null,
    description text not null,
    availability enum('Available', 'Exchanged') default 'Available'
) engine=InnoDB;

create table if not exists exchange_requests (
    request_id int auto_increment primary key,
    book_id int not null,
    student_name varchar(100) not null,
    university_id varchar(20) not null,
    message text not null,
    status enum('Pending', 'Accepted', 'Rejected') default 'Pending',
    unique (book_id, university_id),
    foreign key (book_id) references books(book_id)
    on delete cascade
) engine=InnoDB;