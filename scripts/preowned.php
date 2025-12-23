<?php

$bitBeanFile = './to-process.csv';

$outputFileTemplate = './preowned_v{index}.csv';
$outputSourceUnassignFileTemplate = './preowned_v{index}_qty_unassign.csv';
$outputSourceAssignFileTemplate = './preowned_v{index}_qty_assign.csv';
$version = 0;

// Prepare output file name
do  {
    $outputFile = str_replace('{index}', $version, $outputFileTemplate);
    $outputSourceUnassignFile = str_replace('{index}', $version, $outputSourceUnassignFileTemplate);
    $outputSourceAssignFile = str_replace('{index}', $version, $outputSourceAssignFileTemplate);
    $version++;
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
                $header[] = $column;
            }
        } else {
            yield array_combine($header, $data);
        }

        $row++;
    }

    fclose($handle);
}

function formatFloat($value)
{
    $value = (string)$value;
    $value = str_replace(',', '', $value);

    return $value;
}

function getSeries($row)
{
    $series = trim((string)$row['series']);

    if (stripos($series, 'ronef Type 20 GMT') !== false) {
        if ($series === 'Montre d A�ronef Type 20 GMT') {
            $series = "Montre d'Aeronef Type 20 GMT";
        }
    }

    return $series;
}

$cats = json_decode(file_get_contents('./cat.json'), true);

$isHeaderProcessed = false;

$outputFileHandler = fopen($outputFile, 'w'); // open in write only mode (write at the start of the file)

$skuList = [];
foreach (csv_read($bitBeanFile) as $item) {
    $outputData = [];

    $sku = trim((string)$item['item_id']);
    $brand = trim((string)$item['brand']);
    $series = getSeries($item);

    $outputData['sku'] = $sku;
    $outputData['product_websites'] = 'base';
    $outputData['store_view_code'] = null; // 'default';
    $outputData['attribute_set_code'] = 'Preowned';
    $outputData['product_type'] = 'simple';
    $outputData['visibility'] = 'Catalog, Search';
    $outputData['status'] = 1;
    $outputData['manage_stock'] = 1;
    $outputData['categories'] = $cats[$brand] ?? null;

    $nameParts = [
        'PRE-OWNED',
        $brand,
        $series,
    ];
    $name = implode(' ', array_filter($nameParts));
    $outputData['name'] = $name;

    $metaTitle = trim((string)($item['title']));
    if (!$metaTitle) {
        // {{prefix}}{{brand}}{{sku_parent}}{{sku_suffix}}{{series}}{{suffix}}
        $metaTitleParts = [
            'Preowned',
            $brand,
            trim((string)$item['model_no']),
            trim((string)$item['Add on model #']),
            $series,
            'Watch',
        ];

        $metaTitle = implode(' ', array_filter($metaTitleParts));
    }
    $outputData['meta_title'] = $metaTitle;

    // {{prefix}}{{brand}} {{series_group}}{{sku_parent}}{{stock_id}}
    $urlKeyParts = [
        'preowned',
        $brand,
        // TODO: {{series_group}}
        trim((string)$item['model_no']),
        trim((string)$item['item_id']),
    ];
    $urlKey = implode('-', $urlKeyParts);
    $urlKey = strtolower($urlKey);
    $urlKey = preg_replace('/[^\w-]/', '-', $urlKey);
    $urlKey = preg_replace('/-+/', '-', $urlKey);
    $outputData['url_key'] = $urlKey;

    $outputData['price'] = trim((int)$item['selling_price']);

    $statusRaw = trim((string)$item['status']);
    if ($statusRaw === 'NULL' || $statusRaw === '[NULL]') {
        $statusRaw = null;
    }
    switch ($statusRaw) {
        case 'Available':
            $status = 1;
            break;
        case 'On Hold':
            $status = 3;
            break;
        default:
            $status = 0;
            break;
    }
    $outputData['status_preowned'] = $status;

    // Collect sku<->status
    $skuList[$sku] = $status;

    $outputData['available_date'] = trim((string)($item['posted_date'])); // TODO: format date

    $outputData['brand'] = $brand;

    $outputData['sku_parent'] = trim((string)$item['model_no']);

    $outputData['sku_suffix'] = trim((string)$item['Add on model #']);

    $outputData['series_preowned'] = $series;

    $outputData['description'] = trim((string)$item['description']);

    $outputData['created_at'] = trim((string)($item['act_date_added'])); // TODO: format date

    $outputData['size'] = trim((string)($item['size']));

    $outputData['band_material'] = trim((string)($item['strap_material']));

    $bandColor = trim((string)($item['strap_color_id']));
    if ($bandColor === '6') {
        $bandColor = 'Polished';
    }
    $outputData['band_color'] = $bandColor;

    $outputData['buckle_type'] = trim((string)($item['clasp']));

    $condition = trim((string)($item['condition_id']));
    if ($condition === 'New /Unworn') {
        $condition = 'New / Unworn';
    }
    $outputData['condition'] = $condition;

    $outputData['movement_type'] = trim((string)($item['movement_id']));

    $brandCertifications = [];
    if ((int)$item['cosc']) {
        $brandCertifications[] = 'COSC';
    }
    // if ((int)$item['METAS']) {
    //     $brandCertifications[] = 'METAS';
    // }
    $outputData['brand_certification'] = implode(',', $brandCertifications) ?: null;

    $outputData['dial_color'] = trim((string)($item['dial_color']));

    $outputData['case_material'] = trim((string)($item['case_material']));

    $outputData['case_finish_notes'] = trim((string)($item['Case Finish Notes']));

    $outputData['crystal'] = trim((string)($item['crystal']));

    $outputData['case_back'] = trim((string)($item['case_back']));

    $caseShape = trim((string)$item['Shape']);
    $outputData['case_shape'] = $caseShape;

    if ($caseShape === 'Round') {
        $outputData['case_width'] = null;
        $outputData['case_height'] = null;
        $outputData['case_diameter'] = trim((string)($item['case_diameter']));
    } elseif ($caseShape === 'Square') {
        $caseHeight = trim((string)($item['case_length']));
        $caseWidth = trim((string)($item['case_width']));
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
        $outputData['case_width'] = trim((string)($item['case_length']));
        $outputData['case_height'] = trim((string)($item['case_width']));
        $outputData['case_diameter'] = null;
    }

    $outputData['thickness'] = trim((string)($item['case_thickness']));

    $outputData['screw_down_crown'] = trim((string)$item['screw_down_crown']);

    $boxRaw = trim((string)$item['box']);
    if ($boxRaw === 'NULL' || $boxRaw === '[NULL]') {
        $boxRaw = null;
    }
    switch ($boxRaw) {
        case 'Yes':
            $box = 1;
            break;
        default:
            $box = 0;
            break;
    }
    $outputData['box'] = $box;

    $outputData['box_notes'] = trim((string)$item['box_comments']);

    $papersRaw = trim((string)$item['papers']);
    if ($papersRaw === 'NULL' || $papersRaw === '[NULL]') {
        $papersRaw = null;
    }
    switch ($papersRaw) {
        case 'Yes':
            $papers = 1;
            break;
        default:
            $papers = 0;
            break;
    }
    $outputData['papers'] = $papers;

    $outputData['papers_notes'] = trim((string)$item['papers_comments']);

    $outputData['year'] = trim((string)$item['year']);

    $outputData['cost'] = (int)trim((string)($item['retail_price']));

    $outputData['case_m'] = trim((string)($item['m']));
    $outputData['case_ft'] = trim((string)($item['ft']));
    $outputData['case_atm'] = trim((string)($item['atm']));

    $outputData['gtin'] = trim((string)($item['gtin']));

    $factoryWarranty = trim((string)($item['in-house warranty']));
    if (in_array($factoryWarranty, ['Balance of Factory Warranty', 'Full Factory Warranty'])) {
        $factoryWarranty = 1;
    } else {
        $factoryWarranty = 0;
    }
    $outputData['factory_warranty'] = $factoryWarranty;

    $outputData['warranty_preowned'] = trim((string)($item['in-house warranty_dup']));

    $outputData['complication_list'] = trim((string)($item['complications_list']));

    $outputData['gallery_feed'] = 'base';

    $images = explode(',', trim((string)$item['all_image_urls']));
    $images = array_map('trim', $images);
    $images = array_filter($images);
    $images = array_unique($images);

    $validatedImages = [];
    foreach ($images as $image) {
        $image = str_replace(' ', '%20', $image);
        if (@hash_file('sha256', $image)) {
            $validatedImages[] = str_replace(' ', '%20', $image);
        }
    }

    if (!empty($validatedImages)) {
        $firstPic = array_shift($validatedImages);

        $outputData['base_image'] = $firstPic;
        $outputData['small_image'] = $firstPic;
        $outputData['thumbnail_image'] = $firstPic;
        $outputData['swatch_image'] = $firstPic;
    }

    $outputData['additional_images'] = implode(',', $validatedImages);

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


$outputUnassignFileHandler = fopen($outputSourceUnassignFile, 'w'); // open in write only mode (write at the start of the file)
$outputAssignFileHandler = fopen($outputSourceAssignFile, 'w'); // open in write only mode (write at the start of the file)

fputcsv($outputUnassignFileHandler, ['source_code', 'sku', 'status', 'quantity']);
fputcsv($outputAssignFileHandler, ['source_code', 'sku', 'status', 'quantity']);

foreach ($skuList as $sku => $status) {
    fputcsv(
        $outputUnassignFileHandler,
        [
            'source_code' => 'default',
            'sku' => $sku,
            'status' => 0,
            'quantity' => 0,
        ]
    );
    fputcsv(
        $outputAssignFileHandler,
        [
            'source_code' => 'in-store-pickup',
            'sku' => $sku,
            'status' => 1,
            'quantity' => $status === 1 ? 1 : 0,
        ]
    );
}

fclose($outputUnassignFileHandler);
fclose($outputAssignFileHandler);

