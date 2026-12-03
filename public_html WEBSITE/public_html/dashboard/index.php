<?php
/**
 * Legacy Dashboard Decommissioned Notice & Redirect
 * Website administration has been permanently unified into the central Signature House PMS.
 */
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Management Moved to PMS | Signature House Luxor</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #0E131F;
            color: #F8FAFC;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .card {
            background: #172033;
            border: 1px solid rgba(198, 154, 57, 0.3);
            border-radius: 16px;
            padding: 40px;
            max-width: 520px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }
        .badge {
            display: inline-block;
            background: rgba(198, 154, 57, 0.15);
            color: #C69A39;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        h1 {
            font-size: 24px;
            margin: 0 0 12px;
            color: #FFFFFF;
        }
        p {
            color: #94A3B8;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 28px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #C69A39;
            color: #0E131F;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            transition: opacity 0.2s;
        }
        .btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">Architecture Consolidation</div>
        <h1>Website Administration Moved</h1>
        <p>The legacy website dashboard has been securely decommissioned. All website content, pages, rooms, services, and reservations are now managed directly inside the central <strong>Signature House PMS</strong>.</p>
        <a href="http://127.0.0.1:5173/website-management" class="btn">Open Signature House PMS</a>
    </div>
</body>
</html>
