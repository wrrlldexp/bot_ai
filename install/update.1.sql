ALTER TABLE  `gridOrders` ADD  `amount` DECIMAL( 18, 2 ) NOT NULL ;
ALTER TABLE  `gridOrders` ADD  `date_create` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
UPDATE  `gridOrders` SET  `amount` =  '0.10', `date_create` = NOW( );

ALTER TABLE  `orderItems` ADD  `date_create` timestamp NULL DEFAULT NULL AFTER  `gridOrderId` ;
ALTER TABLE  `orderItems` ADD  `count_complete` int(10) NOT NULL DEFAULT '0';

DROP TABLE pay;
DROP TABLE worker;