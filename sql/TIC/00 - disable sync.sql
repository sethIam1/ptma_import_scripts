UPDATE core_config_data SET value = 0 WHERE path = 'pim/general/enabled';

DELETE FROM flag WHERE flag_code LIKE 'pim_%';
