DELETE `o` FROM `eav_attribute_option` AS `o`
LEFT JOIN `eav_attribute` AS `a` ON `o`.`attribute_id` = `a`.`attribute_id`
WHERE `a`.`attribute_code` IN (
    'brand',
    'brand_certification',
    'series',

    'delivery',
    'shipping_tier',
    'size',
    'warranty',

    'band',
    'band_color',
    'band_material',
    'buckle',
    'buckle_characteristic',
    'buckle_type',

    'dial_color',
    'dial_finish',
    'flange_indication',
    'date_indicator',
    'date_location',
    'hand_finish',
    'hands_material',
    'hour_marker',
    'hour_marker_color',
    'hour_marker_type',
    'lum',
    'second_hand',
    'subdial_color',
    'track',

    'calibre',
    'movement_type',

    'bezel_characteristics',
    'bezel_type',
    'case_shape',
    'crystal',
    'finish',
    'material',

    'vendor',
    'condition',
    'case_back',
    'warranty_preowned'
);

ALTER TABLE eav_attribute_option AUTO_INCREMENT = 4;
ALTER TABLE eav_attribute_option_value AUTO_INCREMENT = 4;
