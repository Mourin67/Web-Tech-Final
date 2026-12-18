
CREATE DATABASE IF NOT EXISTS blood_connect;

USE blood_connect;

-- Receiver: New Blood Request
CREATE TABLE IF NOT EXISTS blood_requests (

    request_id INT AUTO_INCREMENT PRIMARY KEY,

    receiver_id INT NULL,

    blood_group VARCHAR(3) NOT NULL,

    units_required INT NOT NULL,

    hospital_name VARCHAR(150),

    reason VARCHAR(200),

    status VARCHAR(30) DEFAULT 'Pending Approval',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB AUTO_INCREMENT=1001;
