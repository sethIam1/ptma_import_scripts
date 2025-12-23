<?php

$bitBeanFile = './to-process.csv';

$outputFileTemplate = './products_v{index}.csv';
$version = 0;

// Prepare output file name
do  {
    $outputFile = str_replace('{index}', $version++, $outputFileTemplate);
} while (file_exists($outputFile));

function csv_read($filename, $separator = ',',  $enclosure = "\"", $escape = '\\')
{
    $header = [];
    $row = 0;
    # tip: don't do that every time calling csv_read(), pass handle as param instead ;)
    $handle = fopen($filename, "r");

    if ($handle === false) {
        return false;
    }

    while (($data = fgetcsv($handle, 0, $separator, $enclosure, $escape)) !== false) {
        if (0 == $row) {
            $header = [];
            foreach ($data as $column) {
                if (in_array($column, $header, true)) {
                    if ($column === 'description') {
                        if (!in_array('movement_notes', $header, true)) {
                            $column = 'movement_notes';
                        } else {
                            $column = 'delivery_notes';
                        }
                    } else {
                        $column .= '_dup';
                    }
                }

                if (base64_encode(substr($column, 0, 3)) === '77u/') {
                    $column = substr($column, 3);
                }

                $header[] = $column;
            }
        } else {
            yield array_combine($header, $data);
        }

        $row++;
    }

    fclose($handle);
}

function getSeries(array $item) {
    $series = trim((string)$item['series']);
    if ((!$series || $series === 'NULL' || $series === '[NULL]') && trim((string)$item['model_no']) === 'DM2108A-S-BK') {
        $series = 'Engineer Master II Skindiver Heritage';
    }

    return $series;
}

function formatFloat($value)
{
    $value = (string)$value;
    $value = str_replace(',', '', $value);

    return $value;
}

$isHeaderProcessed = false;

$outputFileHandler = fopen($outputFile, 'w'); // open in write only mode (write at the start of the file)

$generator = csv_read($bitBeanFile);
foreach ($generator as $item) {
    $outputData = [];

    $sku = trim((string)$item['model_no']);

    $outputData['sku'] = $sku;
    $outputData['product_websites'] = 'base';
    $outputData['store_view_code'] = null; // 'default';
    $outputData['attribute_set_code'] = 'Watch';
    $outputData['product_type'] = 'simple';
    $outputData['visibility'] = 'Catalog, Search';
    $outputData['status'] = 1;
    $outputData['share_with_tpc'] = 'Yes';

    $nameParts = [
        trim((string)$item['brand']),
        getSeries($item),
        'Watch'
    ];
    $name = implode(' ', array_filter($nameParts));
    $outputData['name'] = $name;


    $metaTitle = trim((string)$item['title']);
    if (!$metaTitle) {
        // {{sku}}{{sku_suffix}}{{brand}}{{series}}{{size}}{{suffix}}
        $metaTitleParts = [
            $sku,
            trim((string)$item['model_no_2']),
            trim((string)$item['brand']),
            getSeries($item),
            trim((string)$item['size']),
            'Watch'
        ];

        $metaTitle = implode(' ', array_filter($metaTitleParts));
    }
    $outputData['meta_title'] = $metaTitle;

    // {{brand}}{{series}}{{sku}}{{sku_suffix}}
    $urlKeyParts = [
        trim((string)$item['brand']),
        getSeries($item),
        $sku,
        trim((string)$item['model_no_2']),
    ];

    $urlKey = implode('-', array_filter($urlKeyParts));
    $urlKey = strtolower($urlKey);
    $urlKey = preg_replace('/[^\w-]/', '-', $urlKey);
    $urlKey = preg_replace('/-+/', '-', $urlKey);

    $outputData['url_key'] = $urlKey;

    $outputData['item_id'] = trim((string)$item['item_id']);

    // $outputData['sku_alphanum'] = trim((string)$item['model_no_alphanum']); // The "as is" value from the client file
    $outputData['sku_alphanum'] = preg_replace('/[^a-zA-Z0-9]/', '', $sku); // Automatically re-enerated value based on "model_no"

    $status = trim((string)$item['status']);
    if ($status === 'NULL' || $status === '[NULL]') {
        $status = null;
    }
    $outputData['status_watch'] = $status ?: 'Disabled';

    $outputData['sku_suffix'] = trim((string)$item['model_no_2']);
    // $outputData['sku_suffix_2'] = trim((string)$item['Add on model # 2']);
    $outputData['sku_aka'] = trim((string)$item['model_aka']);

    $outputData['brand'] = trim((string)$item['brand']);
    $outputData['series_group'] = trim((string)$item['series_group']);
    $outputData['series'] = getSeries($item);

    $description = trim((string)$item['product description']);
    if ($description === 'NULL' || $description === '[NULL]') {
        $description = '';
    }

    $outputData['show_additional_details'] = $description ? 'Yes' : 'No';
    $outputData['description'] = $description;

    $outputData['size'] = trim((string)$item['size']);

    $outputData['band_material'] = trim((string)$item['band_material']);
    $outputData['band_color'] = trim((string)$item['band_color']);
    $outputData['band'] = trim((string)$item['band_name']);
    $outputData['band_notes'] = trim((string)$item['band_notes']);

    $outputData['movement_type'] = trim((string)$item['movement']);
    $outputData['movement_notes'] = trim((string)$item['movement_notes']);
    $outputData['main_dial_color'] = trim((string)$item['dial_color']);
    $outputData['dial_notes'] = trim((string)$item['Dial notes']);
    $outputData['case_material'] = trim((string)$item['case_material']);
    $outputData['case_finish_notes'] = trim((string)$item['CASE_NOTES']);
    $outputData['buckle_type'] = trim((string)$item['clasp']);
    $outputData['buckle'] = trim((string)$item['buckle name']);
    $outputData['buckle_characteristic'] = trim((string)$item['clasp_characteristic']);
    $outputData['buckle_notes'] = trim((string)$item['clasp_notes']);
    $outputData['bezel_type'] = trim((string)$item['bezel']);
    $outputData['bezel_notes'] = trim((string)$item['bezel_NOTES']);
    $outputData['crystal'] = trim((string)$item['crystal']);

    $caseBack = trim((string)$item['case_back']);
    if ($caseBack === 'None') {
        $caseBack = null;
    }
    $outputData['case_back'] = $caseBack;

    $caseShape = trim((string)$item['case_shape']);
    $outputData['case_shape'] = $caseShape;
    if ($caseShape === 'Round') {
        $outputData['case_width'] = null;
        $outputData['case_height'] = null;
        $outputData['case_diameter'] = $item['case_width'];
    } elseif ($caseShape === 'Square') {
        $caseHeight = $item['case_length'];
        $caseWidth = $item['case_width'];
        if ($caseHeight && $caseWidth) {
            $outputData['case_width'] = $caseHeight;
            $outputData['case_height'] = $caseWidth;
        }
        if ($caseHeight && !$caseWidth) {
            $outputData['case_width'] = $caseHeight;
            $outputData['case_height'] = $caseHeight;
        }
        if (!$caseHeight && $caseWidth) {
            $outputData['case_width'] = $caseWidth;
            $outputData['case_height'] = $caseWidth;
        }

        $outputData['case_diameter'] = null;
    } else {
        $outputData['case_width'] = $item['case_length'];
        $outputData['case_height'] = $item['case_width'];
        $outputData['case_diameter'] = null;
    }

    $outputData['thickness'] = (float)$item['case_thickness'] ?: null;

    $screwDownCrown = trim((string)$item['screw_down_crown']);
    if ($screwDownCrown === '1') {
        $screwDownCrown = 'Yes';
    } elseif ($screwDownCrown === '0') {
        $screwDownCrown = 'No';
    } else {
        $screwDownCrown = '';
    }
    $outputData['screw_down_crown'] = $screwDownCrown;

    $outputData['case_m'] = trim((string)$item['water_resistant']);
    $outputData['case_atm'] = trim((string)$item['Water ATM']);
    $outputData['case_ft'] = trim((string)$item['Water FT']);

    $outputData['lug_width'] = $item['lug_width'];
    $outputData['created_at'] = $item['act_date_added']; // TODO: format date
    $outputData['updated_at'] = $item['date_changed']; // TODO: format date
    $outputData['date_recent'] = $item['date_added']; // TODO: format date

    $priceRetail = trim($item['price_retail']);
    if ($priceRetail === 'NULL' || $priceRetail === '[NULL]') {
        $priceRetail = null;
    } else {
        $priceRetail = formatFloat($priceRetail);
    }

    if (!$priceRetail) {
        $priceRetail = 0;
    }

    $priceOur = trim($item['price_our']);
    if ($priceOur === 'NULL' || $priceOur === '[NULL]') {
        $priceOur = 0;
    } else {
        $priceOur = formatFloat($priceOur);
    }

    if (!$priceOur) {
        $priceOur = $priceRetail;
    }

    $outputData['cost'] = $priceRetail !== null ? $priceRetail : $priceOur;
    $outputData['price'] = $priceOur === 0 && $priceRetail !== null ? $priceRetail : $priceOur;

    $priceSpecial = trim($item['price_special']);
    if ($priceSpecial === 'NULL' || $priceSpecial === '[NULL]') {
        $priceSpecial = null;
    } else {
        $priceSpecial = formatFloat($priceSpecial);
    }

    $outputData['special_price'] = strlen($priceSpecial) && (int)$priceSpecial > 0 ? $priceSpecial : null;
    $outputData['is_special_price'] = ((int)$item['price_on_special'] > 0) ? 'Yes' : 'No';
    $outputData['show_recent'] = ((int)$item['show_recent'] > 0) ? 'Yes' : 'No';
    $outputData['warranty'] = $item['warranty'];
    $outputData['delivery'] = $item['delivery'];
    $outputData['shipping_tier'] = $item['shipping_tier'];
    // $outputData['vendor'] = $item['vendor'];
    // $outputData['vendor_exp'] = $item['vendor_exp'];
    $outputData['all_papers_included'] = ((int)$item['papers_included'] > 0) ? 'Yes' : 'No';
    $outputData['date_reduced'] = $item['date_reduced']; // TODO: format date
    $outputData['show_reduced'] = ((int)$item['show_reduced'] > 0) ? 'Yes' : 'No';
    $outputData['gtin'] = $item['gtin'];
    $outputData['dimensions_notes'] = $item['case_size_txt'];

    $outputData['limited'] = 'No';
    $outputData['special'] = 'No';
    if ($item['limited eidtion'] === 'Limited Edition') {
        $outputData['limited'] = 'Yes';
    }
    if ($item['special edition'] === 'Special Edition') {
        $outputData['special'] = 'Yes';
    }

    $outputData['edition_notes'] = $item['special edition notes'];
    $outputData['limited_qty'] = (int)$item['le_qty'] ?: null;

    $outputData['reserve_hours'] = $item['reserve'];
    // TODO: reserve_days
    $outputData['components'] = $item['parts'];
    $outputData['vph'] = $item['vph'];
    // TODO: hz
    $outputData['jewels'] = $item['jewels'];
    $outputData['in_house'] = ((int)$item['inhouse_movement'] > 0) ? 'Yes' : 'No';

    $brandCertifications = [];
    if ((int)$item['cosc']) {
        $brandCertifications[] = 'COSC';
    }
    if ((int)$item['METAS']) {
        $brandCertifications[] = 'METAS';
    }
    $outputData['brand_certification'] = implode(',', $brandCertifications) ?: null;
    $outputData['complication_list'] = trim($item['complications_list']) ?: null;

    $isOwnPic = (int)(trim($item['own_pic']) ?: null);
    $galleryFeed = $isOwnPic ? 'base' : 'brand';
    $outputData['gallery_feed'] = $galleryFeed;

    $outputData['base_image'] = null;
    $outputData['small_image'] = null;
    $outputData['thumbnail_image'] = null;
    $outputData['swatch_image'] = null;
    $outputData['additional_images'] = null;

    if ($item['pic_big'] && $item['pic_big'] !== 'NULL' && $item['pic_big'] !== '[NULL]') {
        $outputData['base_image'] = $item['pic_big'];
        $outputData['small_image'] = $item['pic_big'];
        $outputData['thumbnail_image'] = $item['pic_big'];
        $outputData['swatch_image'] = $item['pic_big'];

        $hasPicBig = true;
    } else {
        $hasPicBig = false;
    }

    $altPicsCodes = [
        'pic_alt1',
        'pic_alt2',
        'pic_alt3',
        'pic_alt4',
        'pic_alt5',
        'pic_alt6',
    ];

    $altPics = [];
    foreach ($altPicsCodes as $altPicsCode) {
        if ($item[$altPicsCode] && $item[$altPicsCode] !== 'NULL' && $item[$altPicsCode] !== '[NULL]') {
            $altPics[] = $item[$altPicsCode];
        }
    }

    $altPics = array_unique($altPics);
    if (!empty($altPics)) {
        if (!$hasPicBig) {
            $firstPic = array_shift($altPics);

            $outputData['base_image'] = $firstPic;
            $outputData['small_image'] = $firstPic;
            $outputData['thumbnail_image'] = $firstPic;
            $outputData['swatch_image'] = $firstPic;
        }

        $outputData['additional_images'] = implode(',', $altPics);
    }


    if (!$isHeaderProcessed) {
        fputcsv($outputFileHandler, array_keys($outputData));
        $isHeaderProcessed = true;
    }

    foreach ($outputData as $key => $value) {
        if ($value === 'NULL' || $value === '[NULL]') {
            $outputData[$key] = null;
        }
    }

    fputcsv($outputFileHandler, $outputData);
}

fclose($outputFileHandler);
