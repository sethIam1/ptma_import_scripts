<?php

$bitBeanFile = './to-process.csv';

$outputFileTemplate = './status_v{index}.csv';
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

$isHeaderProcessed = false;

$outputFileHandler = fopen($outputFile, 'w'); // open in write only mode (write at the start of the file)

$generator = csv_read($bitBeanFile);
foreach ($generator as $item) {
    $outputData = [];

    $outputData['sku'] = trim((string)$item['model_no']);

    $status = trim((string)$item['status']);
    if ($status === 'NULL' || $status === '[NULL]') {
        $status = null;
    }
    $outputData['status_watch'] = $status ?: 'Disabled';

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
