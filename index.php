<?php
/**
 * Version A: Self‑referencing form + column layout (nested tables)
 * Fetches manufacturer and vehicle data from web services.
 */

// --- Helper: fetch raw content ---
function getRawContent($url) {
    return file_get_contents($url);
}

// --- Fetch manufacturers ---
$manufacturerUrl = "https://wwwlab.webug.se/examples/XML/vehiclesservice/manufacturer";
$manRaw = getRawContent($manufacturerUrl);
$manufacturers = [];

if ($manRaw !== false) {
    $manData = json_decode($manRaw, true);
    if (is_array($manData)) {
        foreach ($manData as $item) {
            if (isset($item[0], $item[1])) {
                $manufacturers[] = ['name' => $item[0], 'country' => $item[1]];
            }
        }
    }
}

// --- Get selected country and fetch vehicles ---
$selectedCountry = isset($_GET['country']) ? $_GET['country'] : '';
$vehiclesByManufacturer = [];

if (!empty($selectedCountry)) {
    $vehicleUrl = "https://wwwlab.webug.se/examples/XML/vehiclesservice/vehicles/?country=" . urlencode($selectedCountry);
    $vehicleRaw = getRawContent($vehicleUrl);
    
    if ($vehicleRaw !== false) {
        $vehData = json_decode($vehicleRaw, true);
        if (is_array($vehData)) {
            // Structure: [ [manufacturer, [ [model, drivetrain, hp, years, image], ... ] ], ... ]
            foreach ($vehData as $manufacturerEntry) {
                if (count($manufacturerEntry) >= 2) {
                    $manufacturer = $manufacturerEntry[0];
                    $vehicleList = $manufacturerEntry[1];
                    if (is_array($vehicleList)) {
                        foreach ($vehicleList as $vehicle) {
                            if (count($vehicle) >= 5) {
                                $vehiclesByManufacturer[$manufacturer][] = [
                                    'manufacturer' => $manufacturer,
                                    'model' => $vehicle[0],
                                    'hp' => $vehicle[2],
                                    'image' => $vehicle[4]
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vehicle Catalog - Version A</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        h1, h2 {
            color: #333;
        }
        form {
            margin-bottom: 20px;
        }
        select, input[type="submit"] {
            padding: 5px;
            font-size: 1em;
        }
        .manufacturer-table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 20px;
        }
        .manufacturer-table th, .manufacturer-table td {
            border: 1px solid #ddd;
            padding: 12px;
            vertical-align: top;
        }
        .manufacturer-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .manufacturer-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .manufacturer-table tr:nth-child(odd) {
            background-color: #ffffff;
        }
        .vehicle-table {
            border-collapse: collapse;
            width: 100%;
        }
        .vehicle-table td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
            vertical-align: top;
        }
        .red-text {
            color: red;
        }
        .black-text {
            color: black;
        }
        img {
            max-width: 100px;
            height: auto;
            display: block;
            margin: 0 auto 5px auto;
        }
        .vehicle-name {
            font-weight: bold;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <h1>Vehicle Catalog (Version A)</h1>

    <form method="get" action="">
        <label for="country">Select a manufacturer:</label>
        <select name="country" id="country">
            <option value="">-- Please choose a manufacturer --</option>
            <?php foreach ($manufacturers as $man): ?>
                <option value="<?php echo htmlspecialchars($man['country']); ?>"
                    <?php if ($selectedCountry == $man['country']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($man['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="submit" value="Show vehicles">
    </form>

    <?php if (!empty($selectedCountry)): ?>
        <?php if (empty($vehiclesByManufacturer)): ?>
            <p>No vehicles found for the selected country.</p>
        <?php else: ?>
            <h2>Vehicles from <?php echo htmlspecialchars($selectedCountry); ?></h2>
            <table class="manufacturer-table">
                <thead>
                    <tr>
                        <th>Manufacturer</th>
                        <th>Vehicles</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehiclesByManufacturer as $manufacturer => $vehicles): ?>
                     <tr>
                        <td style="width: 20%; font-weight: bold;"><?php echo htmlspecialchars($manufacturer); ?></td>
                        <td>
                            <table class="vehicle-table">
                                <tr>
                                    <?php foreach ($vehicles as $vehicle): ?>
                                    <?php
                                        $hpRaw = $vehicle['hp'];
                                        $hpValue = (int) filter_var($hpRaw, FILTER_SANITIZE_NUMBER_INT);
                                        $hpClass = ($hpValue > 300) ? 'red-text' : 'black-text';
                                        $imageBaseUrl = "https://wwwlab.webug.se/examples/XML/vehicleImages/";
                                        $imagePath = $imageBaseUrl . rawurlencode($vehicle['image']);
                                    ?>
                                    <td>
                                        <?php if (!empty($vehicle['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($imagePath); ?>"
                                                 alt="<?php echo htmlspecialchars($vehicle['manufacturer'] . ' ' . $vehicle['model']); ?>">
                                        <?php else: ?>
                                            <div style="height:100px;">No image</div>
                                        <?php endif; ?>
                                        <div class="vehicle-name"><?php echo htmlspecialchars($vehicle['model']); ?></div>
                                        <div class="<?php echo $hpClass; ?>"><?php echo htmlspecialchars($vehicle['hp']); ?></div>
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                            </table>
                        </td>
                     </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>