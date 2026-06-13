<?php
/**
 * tariff.php - Sample Tariff / Pricing Chart Reference
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fare Chart | AntiGravity Taxi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            padding: 40px 15px;
        }
        .tariff-container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            border: 1px solid #e9ecef;
        }
        .tariff-header {
            background: #fff600; /* Yellow from reference */
            text-align: center;
            padding: 20px;
            border-bottom: 2px solid #333;
        }
        .tariff-header h2 {
            margin: 0;
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            color: #000;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .table-custom {
            margin-bottom: 0;
        }
        .table-custom thead th {
            background-color: #92d050; /* Green from reference */
            color: #000;
            font-weight: 700;
            text-align: center;
            border-bottom: 2px solid #333;
            border-right: 1px solid #7cb342;
            padding: 12px;
            font-family: 'Outfit', sans-serif;
            text-transform: uppercase;
        }
        .table-custom thead th:last-child {
            border-right: none;
        }
        .table-custom tbody td {
            background-color: #bce6eb; /* Light blue from reference */
            color: #000;
            font-weight: 600;
            text-align: center;
            border-right: 1px solid #99d2d9;
            border-bottom: 1px solid #99d2d9;
            padding: 10px;
        }
        .table-custom tbody td:last-child {
            border-right: none;
        }
        
        /* Extra rows styling */
        .extra-row-blue td {
            background-color: #00b0f0 !important; /* Brighter blue for extra km/hr */
            color: #000;
            font-weight: 700;
            font-size: 1.1rem;
            text-align: center;
            border-bottom: 1px solid #0099d1 !important;
        }
        .extra-row-green td {
            background-color: #92d050 !important; /* Green for A/C */
            color: #000;
            font-weight: 700;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #6366f1;
            text-decoration: none;
            font-weight: 600;
        }
        .back-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" class="back-btn">&larr; Back to Home</a>
    
    <div class="tariff-container">
        <div class="tariff-header">
            <h2>SHRI DEEPAM CABS</h2>
        </div>
        
        <div class="table-responsive">
            <table class="table table-custom table-borderless">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>KM</th>
                        <th>UP DOWN</th>
                        <th>DROP</th>
                        <th>TIME</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Rows based on the reference image -->
                    <tr><td>1</td><td>3</td><td></td><td>200</td><td></td></tr>
                    <tr><td>2</td><td>20</td><td>650</td><td>550</td><td>2 HOURS</td></tr>
                    <tr><td>3</td><td>30</td><td>700</td><td>600</td><td>2 HOURS</td></tr>
                    <tr><td>4</td><td>40</td><td>800</td><td>700</td><td>3 HOURS</td></tr>
                    <tr><td>5</td><td>50</td><td>950</td><td>850</td><td>3 HOURS</td></tr>
                    <tr><td>6</td><td>60</td><td>1050</td><td>900</td><td>3 HOURS</td></tr>
                    <tr><td>7</td><td>70</td><td>1200</td><td>1000</td><td>4 HOURS</td></tr>
                    <tr><td>8</td><td>100</td><td>1500</td><td>1400</td><td>5 HOURS</td></tr>
                    <tr><td>9</td><td>140</td><td></td><td>2000</td><td>6 HOURS</td></tr>
                    <tr><td>10</td><td>200</td><td></td><td>2600</td><td>8 HOURS</td></tr>
                    <tr><td>11</td><td>250</td><td></td><td>3200</td><td>9 HOURS</td></tr>
                    <tr><td>12</td><td>300</td><td></td><td>3800</td><td>12 HOURS</td></tr>
                    <tr><td>13</td><td>400</td><td></td><td>4900</td><td>15 HOURS</td></tr>
                    <tr><td>14</td><td>460</td><td></td><td>5500</td><td>17 HOURS</td></tr>
                    <tr><td>15</td><td>500</td><td></td><td>6100</td><td>20 HOURS</td></tr>
                    <tr><td>16</td><td>600</td><td></td><td>7100</td><td>24 HOURS</td></tr>
                    <tr><td>17</td><td>800</td><td></td><td>9100</td><td>34 HOURS</td></tr>
                    <tr><td>18</td><td>1000</td><td></td><td>11500</td><td>42 HOURS</td></tr>
                    
                    <!-- Extra Fees Section -->
                    <tr class="extra-row-blue">
                        <td colspan="5">Extra Km - 13</td>
                    </tr>
                    <tr class="extra-row-blue">
                        <td colspan="5">Extra Hour - 1 hours 90/-rs</td>
                    </tr>
                    <tr class="extra-row-blue">
                        <td colspan="5">Extra Toll + Permit</td>
                    </tr>
                    <tr class="extra-row-green">
                        <td colspan="5">Extra A/C Km- 1.5rs</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
