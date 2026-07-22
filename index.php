<?php
// ============================================
// BACKEND API HANDLER (PHP)
// ============================================

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    $merchant_id = '100555392';
    $api_key = '03397615b7e1ce16dd947298ae3d4e98';
    $callback_url = 'https://valtclub.netlify.app';

    $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
    $order_no = isset($input['order_no']) ? $input['order_no'] : 'VALT' . time();
    $plan_label = isset($input['plan']) ? $input['plan'] : '';

    if ($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid amount']);
        exit;
    }

    $formatted_amount = number_format($amount, 2, '.', '');
    $params = ['merchant_id' => $merchant_id, 'amount' => $formatted_amount, 'merchant_order_no' => $order_no, 'callback_url' => $callback_url];
    ksort($params);
    $signStr = '';
    foreach ($params as $k => $v) { $signStr .= $k . '=' . $v . '&'; }
    $signStr .= 'key=' . $api_key;
    $signature = md5($signStr);

    $payload = [
        'merchant_id' => $merchant_id,
        'api_key' => $api_key,
        'amount' => $formatted_amount,
        'merchant_order_no' => $order_no,
        'callback_url' => $callback_url,
        'extra' => $plan_label,
        'signature' => $signature
    ];

    $ch = curl_init('https://api.watchpays.com/v1/create');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        echo json_encode(['success' => false, 'message' => 'CURL Error: ' . $curl_error]);
        exit;
    }
    if ($http_code !== 200) {
        echo json_encode(['success' => false, 'message' => 'HTTP Error: ' . $http_code]);
        exit;
    }

    echo $response;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>ValtClub - Premium Cards</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f0f2f5;
            color: #1a1a2e;
            overflow: hidden;
            height: 100vh;
            position: relative;
        }

        .app-container {
            max-width: 430px;
            margin: 0 auto;
            height: 100vh;
            background: #f5f7fa;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.04);
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideUp { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
        @keyframes shimmer { 0% { background-position: -200% 0; } 100% { background-position: 200% 0; } }
        @keyframes ripple { to { transform: scale(4); opacity: 0; } }
        @keyframes countdownPulse { 0%, 100% { transform: scale(1); color: #22c55e; } 50% { transform: scale(1.05); color: #ef4444; } }

        ::-webkit-scrollbar { width: 2px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 10px; }

        .page { display: none; height: calc(100vh - 68px); overflow-y: auto; padding: 0 16px 20px; background: #f5f7fa; animation: fadeUp 0.4s ease; }
        .page.active { display: block; }

        /* ===== HEADER ===== */
        .page-header {
            padding: 14px 0 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
            background: rgba(245, 247, 250, 0.88);
        }
        .page-header-left { display: flex; align-items: center; gap: 10px; }
        .logo-icon {
            width: 38px; height: 38px;
            border-radius: 12px;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 17px; font-weight: 800;
            box-shadow: 0 4px 16px rgba(108, 99, 255, 0.2);
        }
        .logo-text { font-size: 19px; font-weight: 800; color: #1a1a2e; letter-spacing: -0.5px; }
        .logo-text span { background: linear-gradient(135deg, #6C63FF, #3F3D9E); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .header-right { display: flex; align-items: center; gap: 10px; }
        .live-badge {
            font-size: 10px; font-weight: 600; color: #22c55e;
            background: #dcfce7; padding: 4px 12px; border-radius: 20px;
            display: flex; align-items: center; gap: 5px;
        }
        .live-badge i { font-size: 6px; animation: pulse 1.5s infinite; }
        .live-badge .count { font-weight: 700; min-width: 28px; display: inline-block; text-align: center; }
        .user-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 700; font-size: 14px;
            cursor: pointer; transition: all 0.3s;
            box-shadow: 0 2px 12px rgba(108, 99, 255, 0.15);
        }
        .user-avatar:hover { transform: scale(1.05); }

        /* ===== AUTH ===== */
        .auth-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 100%;
            padding: 40px 0;
            animation: fadeUp 0.6s ease;
        }
        .auth-logo {
            font-size: 42px; font-weight: 900; text-align: center;
            margin-bottom: 4px;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .auth-subtitle { text-align: center; color: #8e8e93; font-size: 14px; margin-bottom: 32px; }
        .auth-input-group { margin-bottom: 14px; }
        .auth-input-group label { display: block; font-size: 13px; font-weight: 600; color: #1a1a2e; margin-bottom: 5px; }
        .auth-input-group input {
            width: 100%; padding: 14px 16px;
            border: 2px solid #e5e7eb; border-radius: 12px;
            font-size: 15px; font-family: 'Inter', sans-serif;
            transition: all 0.3s; background: #ffffff; color: #1a1a2e;
        }
        .auth-input-group input:focus { outline: none; border-color: #6C63FF; box-shadow: 0 0 0 4px rgba(108, 99, 255, 0.06); }
        .auth-input-group input::placeholder { color: #b0b0b8; }
        .btn-auth {
            width: 100%; padding: 16px;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            color: #fff; border: none; border-radius: 12px;
            font-weight: 700; font-size: 16px; cursor: pointer;
            transition: all 0.3s; box-shadow: 0 4px 20px rgba(108, 99, 255, 0.2);
            margin-top: 8px; position: relative; overflow: hidden;
        }
        .btn-auth:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(108, 99, 255, 0.3); }
        .btn-auth:active { transform: scale(0.98); }

        /* ===== HOME PAGE - HERO ===== */
        .hero-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 22px 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            animation: slideUp 0.5s ease;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }
        .hero-card .badge {
            display: inline-block;
            background: #e8edff;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
            color: #4a6cf7;
            margin-bottom: 8px;
        }
        .hero-card .title {
            font-size: 20px;
            font-weight: 800;
            color: #1a1a2e;
            line-height: 1.2;
            margin-bottom: 4px;
        }
        .hero-card .title .highlight {
            color: #4a6cf7;
            background: #e8edff;
            padding: 0 8px;
            border-radius: 4px;
            display: inline-block;
        }
        .hero-card .desc {
            font-size: 13px;
            color: #6b6b80;
            line-height: 1.7;
            margin-bottom: 10px;
        }
        .hero-card .desc strong { color: #4a6cf7; }
        .hero-card .features {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .hero-card .features .f {
            font-size: 11px;
            font-weight: 500;
            color: #4a6cf7;
            display: flex;
            align-items: center;
            gap: 4px;
            background: #f0f4ff;
            padding: 3px 12px;
            border-radius: 20px;
        }
        .hero-card .features .f i { font-size: 10px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }
        .stat-card {
            background: #ffffff;
            padding: 14px 10px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            transition: all 0.3s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); }
        .stat-number { font-size: 18px; font-weight: 800; color: #1a1a2e; }
        .stat-label { font-size: 10px; color: #8e8e93; margin-top: 2px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px; }

        .trust-badges {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 16px;
            animation: fadeUp 0.7s ease;
        }
        .trust-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            background: #ffffff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            color: #1a1a2e;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }
        .trust-badge i { color: #22c55e; font-size: 11px; }

        .offer-card {
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            border-radius: 18px;
            padding: 20px 20px;
            margin-bottom: 16px;
            color: #fff;
            cursor: pointer;
            transition: all 0.3s;
            animation: slideUp 0.6s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(108, 99, 255, 0.2);
        }
        .offer-card:hover { transform: translateY(-2px); box-shadow: 0 8px 36px rgba(108, 99, 255, 0.3); }
        .offer-card::before {
            content: ''; position: absolute; top: -40%; right: -20%;
            width: 200px; height: 200px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;
        }
        .offer-card .offer-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            position: relative;
            z-index: 1;
        }
        .offer-card .offer-title { font-size: 20px; font-weight: 800; margin: 8px 0 4px; position: relative; z-index: 1; }
        .offer-card .offer-price {
            font-size: 14px; opacity: 0.92; position: relative; z-index: 1;
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        }
        .offer-card .offer-price .original { text-decoration: line-through; opacity: 0.5; font-weight: 400; }
        .offer-card .offer-price .discount { background: rgba(255, 215, 0, 0.2); padding: 2px 10px; border-radius: 20px; font-weight: 700; font-size: 12px; }
        .offer-card .offer-timer {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; opacity: 0.85; margin-top: 8px;
            position: relative; z-index: 1;
            background: rgba(255, 255, 255, 0.08);
            padding: 6px 14px; border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            display: inline-flex;
        }
        .offer-card .offer-timer .time { font-weight: 800; font-size: 17px; font-variant-numeric: tabular-nums; }
        .offer-card .offer-btn {
            margin-top: 12px; padding: 8px 28px;
            background: #ffffff; color: #6C63FF;
            border: none; border-radius: 10px;
            font-weight: 700; font-size: 13px;
            cursor: pointer; transition: all 0.3s;
            position: relative; z-index: 1;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
        .offer-card .offer-btn:hover { transform: scale(1.02); box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12); }

        /* ===== CARDS PAGE ===== */
        .section-title { font-size: 18px; font-weight: 700; color: #1a1a2e; margin: 16px 0 12px; display: flex; align-items: center; gap: 8px; }
        .section-title i { color: #6C63FF; }

        .category-tabs {
            display: flex; gap: 8px; margin-bottom: 14px;
            overflow-x: auto; padding: 2px 0; scrollbar-width: none;
        }
        .category-tabs::-webkit-scrollbar { display: none; }
        .category-tab {
            flex-shrink: 0; padding: 8px 18px; border-radius: 12px;
            border: 1px solid #e5e7eb; background: #ffffff;
            color: #8e8e93; font-weight: 600; font-size: 13px;
            cursor: pointer; transition: all 0.3s;
            display: flex; align-items: center; gap: 6px; font-family: 'Inter', sans-serif;
        }
        .category-tab.active {
            background: #6C63FF; border-color: #6C63FF; color: #ffffff; box-shadow: 0 2px 12px rgba(108, 99, 255, 0.2);
        }
        .category-tab i { font-size: 13px; }
        .category-tab:hover:not(.active) { border-color: #6C63FF; color: #1a1a2e; }
        .category-tab.all-tab { order: 999; }

        .product-grid { display: flex; flex-direction: column; gap: 12px; padding-bottom: 12px; }

        .product-card {
            background: #ffffff; border-radius: 16px; padding: 16px 18px;
            border: 1px solid #e5e7eb; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer; animation: fadeUp 0.5s ease; box-shadow: 0 1px 4px rgba(0, 0, 0, 0.02);
        }
        .product-card:hover { border-color: #6C63FF; box-shadow: 0 4px 16px rgba(108, 99, 255, 0.06); transform: translateY(-2px); }
        .product-card:active { transform: scale(0.99); }

        .product-card .card-row { display: flex; justify-content: space-between; align-items: center; }
        .product-card .card-type {
            display: flex; align-items: center; gap: 8px;
            font-weight: 700; font-size: 13px; color: #1a1a2e;
        }
        .product-card .card-type i { font-size: 20px; }
        .product-card .card-type .visa { color: #1a1a2e; }
        .product-card .card-type .mastercard { color: #d4222a; }
        .product-card .card-type .amex { color: #006fcf; }

        .product-card .card-number {
            font-family: 'Inter', monospace; font-size: 20px;
            font-weight: 700; letter-spacing: 2.5px; color: #1a1a2e;
            margin: 8px 0 10px; text-align: center;
        }
        .product-card .card-number .hidden { opacity: 0.2; font-weight: 300; }

        .product-card .card-details {
            display: flex; justify-content: space-between;
            font-size: 13px; color: #4b4b5c; padding: 2px 0;
        }
        .product-card .card-details .label { color: #8e8e93; font-size: 10px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px; }
        .product-card .card-details .value { font-weight: 600; color: #1a1a2e; }

        .product-card .card-footer {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 10px; padding-top: 10px; border-top: 1px solid #f0f0f0;
        }
        .product-card .card-footer .fomo {
            display: flex; align-items: center; gap: 6px; font-size: 11px; color: #8e8e93;
        }
        .product-card .card-footer .fomo .count { color: #22c55e; font-weight: 700; }
        .product-card .card-footer .fomo i { color: #f59e0b; font-size: 10px; }
        .product-card .card-footer .fomo .viewing-text { color: #8e8e93; }
        .product-card .card-footer .price-area { display: flex; align-items: center; gap: 10px; }
        .product-card .card-footer .price { font-weight: 800; font-size: 17px; color: #1a1a2e; }
        .product-card .card-footer .price .currency { font-size: 11px; color: #8e8e93; font-weight: 500; }

        .btn-buy {
            padding: 5px 16px; background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            color: #fff; border: none; border-radius: 8px;
            font-weight: 700; font-size: 12px; cursor: pointer; transition: all 0.3s;
            box-shadow: 0 2px 12px rgba(108, 99, 255, 0.15);
        }
        .btn-buy:hover { transform: scale(1.04); box-shadow: 0 4px 20px rgba(108, 99, 255, 0.25); }
        .btn-buy:active { transform: scale(0.95); }

        .badge-row { display: flex; gap: 4px; margin-top: 6px; flex-wrap: wrap; }
        .badge {
            font-size: 8px; font-weight: 700; padding: 2px 10px; border-radius: 12px;
            display: inline-flex; align-items: center; gap: 3px; letter-spacing: 0.2px;
        }
        .badge.fresh { background: #dcfce7; color: #22c55e; }
        .badge.hot { background: #fef3c7; color: #d97706; }
        .badge.verified { background: #ede9fe; color: #6C63FF; }
        .badge.guarantee { background: #dcfce7; color: #22c55e; }

        /* ===== DASHBOARD ===== */
        .order-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 0; border-bottom: 1px solid #f0f0f0;
            cursor: pointer; transition: all 0.3s;
        }
        .order-item:hover { background: #f8fafc; border-radius: 8px; padding-left: 8px; }
        .order-item:last-child { border-bottom: none; }
        .order-item .left .name { font-weight: 600; font-size: 14px; color: #1a1a2e; }
        .order-item .left .date { font-size: 11px; color: #8e8e93; }
        .order-item .right { text-align: right; }
        .order-item .right .amount { font-weight: 700; color: #1a1a2e; }
        .order-item .right .status { font-size: 11px; font-weight: 600; }
        .order-item .right .status.redeemed { color: #22c55e; }
        .order-item .right .status.pending { color: #f59e0b; }
        .order-item .rebuy-btn {
            padding: 2px 12px; background: #6C63FF; color: #fff;
            border: none; border-radius: 6px; font-weight: 600; font-size: 10px;
            cursor: pointer; transition: all 0.3s;
        }
        .order-item .rebuy-btn:hover { background: #3F3D9E; }

        /* ===== FLOATING SUPPORT ===== */
        .support-float {
            position: fixed; bottom: 80px; right: 20px;
            z-index: 999; cursor: pointer; animation: float 3s ease-in-out infinite;
        }
        .support-float .support-btn {
            width: 54px; height: 54px; border-radius: 50%;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            color: #fff; border: none; box-shadow: 0 4px 24px rgba(108, 99, 255, 0.35);
            font-size: 22px; display: flex; align-items: center; justify-content: center;
            transition: all 0.3s; cursor: pointer;
        }
        .support-float .support-btn:hover { transform: scale(1.08); box-shadow: 0 8px 36px rgba(108, 99, 255, 0.45); }
        .support-float .support-btn:active { transform: scale(0.95); }
        .support-float .support-tooltip {
            position: absolute; right: 64px; top: 50%; transform: translateY(-50%);
            background: #1a1a2e; color: #fff; padding: 5px 12px; border-radius: 10px;
            font-size: 11px; font-weight: 500; white-space: nowrap;
            opacity: 0; pointer-events: none; transition: all 0.3s;
        }
        .support-float .support-tooltip::after {
            content: ''; position: absolute; right: -6px; top: 50%; transform: translateY(-50%);
            border-left: 6px solid #1a1a2e; border-top: 6px solid transparent; border-bottom: 6px solid transparent;
        }
        .support-float:hover .support-tooltip { opacity: 1; }
        .support-float .support-tooltip i { margin-right: 4px; color: #6C63FF; }

        /* ===== BOTTOM NAV ===== */
        .bottom-nav {
            position: fixed; bottom: 0; left: 50%; transform: translateX(-50%);
            width: 100%; max-width: 430px;
            background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(20px);
            border-top: 0.5px solid rgba(0, 0, 0, 0.04);
            display: none; padding: 6px 0 14px; z-index: 999;
        }
        .bottom-nav.show { display: block; }
        .nav-items { display: flex; justify-content: space-around; align-items: center; }
        .nav-item {
            display: flex; flex-direction: column; align-items: center;
            cursor: pointer; padding: 4px 16px; transition: all 0.3s;
            border: none; background: transparent; font-family: 'Inter', sans-serif;
            position: relative;
        }
        .nav-item i { font-size: 22px; color: #8e8e93; transition: all 0.3s; }
        .nav-item.active i { color: #6C63FF; transform: scale(1.1) translateY(-2px); }
        .nav-item span { font-size: 10px; font-weight: 500; color: #8e8e93; margin-top: 2px; transition: all 0.3s; }
        .nav-item.active span { color: #6C63FF; font-weight: 600; }
        .nav-item .badge {
            position: absolute; top: -2px; right: 2px;
            background: #6C63FF; color: #fff; font-size: 9px;
            padding: 1px 6px; border-radius: 10px; font-weight: 700;
            min-width: 18px; text-align: center;
        }

        /* ===== TOAST ===== */
        .toast {
            position: fixed; top: 60px; left: 50%; transform: translateX(-50%);
            background: #1a1a2e; color: #fff; padding: 12px 24px;
            border-radius: 14px; font-weight: 500; font-size: 14px;
            z-index: 9999; display: none; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            max-width: 90%; text-align: center; animation: slideDown 0.3s ease;
        }
        .toast.show { display: block; }
        .toast.success { background: #22c55e; }
        .toast.error { background: #ef4444; }
        .toast.info { background: #6C63FF; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateX(-50%) translateY(-20px); }
            to { opacity: 1; transform: translateX(-50%) translateY(0); }
        }

        /* ===== LOADING ===== */
        .loading-overlay {
            display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(8px);
            z-index: 5000; align-items: center; justify-content: center;
            flex-direction: column; gap: 14px;
        }
        .loading-overlay.show { display: flex; }
        .loading-overlay .loader {
            width: 44px; height: 44px; border: 4px solid #e5e7eb;
            border-radius: 50%; border-top-color: #6C63FF;
            animation: spin 0.8s ease-in-out infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .loading-overlay p { color: #1a1a2e; font-size: 15px; font-weight: 500; }

        /* ===== PAYMENT MODAL ===== */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(12px);
            z-index: 4000; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-overlay.show { display: flex; }

        .modal-card {
            background: #ffffff; border-radius: 28px; padding: 24px 20px;
            max-width: 380px; width: 100%; animation: slideUp 0.4s ease;
            max-height: 90vh; overflow-y: auto; text-align: center;
        }
        .modal-card h2 { font-size: 20px; font-weight: 800; color: #1a1a2e; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .modal-card .sub { color: #8e8e93; font-size: 13px; margin-bottom: 16px; }

        .order-summary {
            background: #f8fafc; border-radius: 14px; padding: 14px;
            margin: 12px 0; text-align: left;
        }
        .order-summary .row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 14px; }
        .order-summary .row .label { color: #8e8e93; }
        .order-summary .row .value { font-weight: 600; color: #1a1a2e; }
        .order-summary .row .value.highlight { color: #6C63FF; font-weight: 800; font-size: 18px; }

        /* Currency List with Images */
        .currency-list { display: flex; flex-direction: column; gap: 10px; margin: 12px 0; }
        .currency-item {
            display: flex; align-items: center; gap: 14px;
            padding: 12px 16px; border-radius: 14px;
            border: 2px solid #e5e7eb; background: #ffffff;
            cursor: pointer; transition: all 0.3s;
        }
        .currency-item.active { border-color: #6C63FF; background: #f0f0ff; box-shadow: 0 2px 12px rgba(108, 99, 255, 0.06); }
        .currency-item:hover:not(.active) { border-color: #d1d5db; }
        .currency-item .icon-img {
            width: 36px; height: 36px; border-radius: 50%;
            object-fit: cover; flex-shrink: 0;
            border: 1px solid #e5e7eb;
        }
        .currency-item .info { flex: 1; text-align: left; }
        .currency-item .info .name { font-weight: 700; font-size: 15px; color: #1a1a2e; }
        .currency-item .info .sub { font-size: 12px; color: #8e8e93; }
        .currency-item .popular { font-size: 9px; color: #6C63FF; font-weight: 700; background: #ede9fe; padding: 2px 10px; border-radius: 12px; }
        .currency-item .check { color: #6C63FF; font-size: 18px; opacity: 0; transition: all 0.3s; }
        .currency-item.active .check { opacity: 1; }

        .network-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 12px 0; }
        .network-option {
            padding: 12px 8px; border-radius: 14px;
            border: 2px solid #e5e7eb; background: #ffffff;
            cursor: pointer; transition: all 0.3s; text-align: center;
        }
        .network-option.active { border-color: #6C63FF; background: #f0f0ff; }
        .network-option .dot { width: 14px; height: 14px; border-radius: 50%; display: inline-block; margin-bottom: 4px; }
        .network-option .nname { font-size: 12px; font-weight: 600; color: #1a1a2e; }
        .network-option .nsub { font-size: 10px; color: #8e8e93; }

        .payment-timer {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            background: #fee2e2; padding: 8px 16px; border-radius: 12px;
            margin: 12px 0; font-weight: 700; font-size: 16px; color: #dc2626;
        }
        .payment-timer .time {
            font-weight: 800; font-size: 20px;
            font-variant-numeric: tabular-nums;
            animation: countdownPulse 1s ease-in-out infinite;
        }

        .payment-address-box {
            background: #f8fafc; border-radius: 14px; padding: 16px;
            margin: 12px 0; text-align: left; border: 1px solid #e5e7eb;
        }
        .payment-address-box .label { font-size: 12px; color: #8e8e93; font-weight: 500; }
        .payment-address-box .addr {
            font-family: monospace; font-size: 12px; word-break: break-all;
            background: #ffffff; padding: 10px 12px; border-radius: 10px;
            border: 1px solid #e5e7eb; margin: 6px 0; cursor: pointer; color: #1a1a2e; text-align: center;
        }
        .payment-address-box .copy-btn {
            padding: 4px 14px; background: #6C63FF; color: #fff;
            border: none; border-radius: 6px; font-weight: 600; font-size: 12px;
            cursor: pointer; transition: all 0.3s;
        }
        .payment-address-box .copy-btn:hover { background: #3F3D9E; }
        .payment-address-box .amount-info { font-size: 12px; color: #8e8e93; margin-top: 4px; }
        .payment-address-box .amount-info strong { color: #1a1a2e; }

        .payment-input {
            width: 100%; padding: 12px 14px;
            border: 2px solid #e5e7eb; border-radius: 12px;
            font-size: 14px; font-family: 'Inter', sans-serif;
            background: #ffffff; color: #1a1a2e;
            transition: all 0.3s; margin: 8px 0; text-align: left;
        }
        .payment-input:focus { outline: none; border-color: #6C63FF; box-shadow: 0 0 0 4px rgba(108, 99, 255, 0.04); }

        .support-link { display: inline-block; color: #6C63FF; font-weight: 700; cursor: pointer; text-decoration: underline; }
        .support-link:hover { color: #3F3D9E; }

        .btn-modal {
            width: 100%; padding: 14px; margin-top: 8px;
            background: linear-gradient(135deg, #6C63FF, #3F3D9E);
            color: #fff; border: none; border-radius: 14px;
            font-weight: 700; font-size: 15px; cursor: pointer;
            transition: all 0.3s; position: relative; overflow: hidden;
        }
        .btn-modal:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(108, 99, 255, 0.2); }
        .btn-modal:active { transform: scale(0.98); }

        .btn-close-modal {
            width: 100%; padding: 12px;
            background: transparent; color: #8e8e93;
            border: none; font-weight: 600; cursor: pointer; margin-top: 4px; transition: all 0.3s;
        }
        .btn-close-modal:hover { color: #1a1a2e; }

        .step-indicator { display: flex; justify-content: center; gap: 8px; margin: 8px 0 12px; }
        .step-dot { width: 8px; height: 8px; border-radius: 50%; background: #e5e7eb; transition: all 0.3s; }
        .step-dot.active { background: #6C63FF; width: 24px; border-radius: 4px; }
        .step-dot.done { background: #22c55e; }

        /* ===== OFFER POPUP ===== */
        .offer-popup-card .popup-icon { font-size: 36px; margin-bottom: 8px; }
        .offer-popup-card .price { font-size: 28px; font-weight: 900; color: #6C63FF; margin: 4px 0; }
        .offer-popup-card .price .original { font-size: 16px; color: #8e8e93; text-decoration: line-through; font-weight: 500; margin-left: 8px; }
        .offer-popup-card .sub-text { color: #8e8e93; font-size: 13px; }

        .offer-popup-card .user-used {
            background: #f8fafc; border-radius: 12px; padding: 12px 16px;
            margin: 10px 0; text-align: left;
        }
        .offer-popup-card .user-used .label { font-size: 12px; font-weight: 600; color: #1a1a2e; margin-bottom: 6px; }
        .offer-popup-card .user-used .label i { color: #6C63FF; }
        .offer-popup-card .user-used .items { display: flex; flex-direction: column; gap: 4px; }
        .offer-popup-card .user-used .items .item {
            font-size: 12px; padding: 4px 0; color: #4b4b5c;
            display: flex; align-items: center; gap: 8px;
        }
        .offer-popup-card .user-used .items .item i { color: #6C63FF; width: 18px; text-align: center; font-size: 14px; }

        .offer-popup-card .guarantee-box {
            background: #f0f4ff; border-radius: 12px; padding: 12px 16px;
            margin: 10px 0; text-align: left;
        }
        .offer-popup-card .guarantee-box .g-item {
            font-size: 13px; color: #1a1a2e; padding: 3px 0;
            display: flex; align-items: center; gap: 8px;
        }
        .offer-popup-card .guarantee-box .g-item i { color: #22c55e; width: 20px; text-align: center; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 430px) {
            .app-container { max-width: 100%; }
            .network-grid { grid-template-columns: 1fr 1fr 1fr; }
        }
    </style>
</head>
<body>

    <!-- ===== TOAST ===== -->
    <div id="toast" class="toast"></div>

    <!-- ===== LOADING ===== -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loader"></div>
        <p>Processing...</p>
    </div>

    <!-- ===== FLOATING SUPPORT ===== -->
    <div class="support-float" id="supportFloat">
        <div class="support-btn" onclick="openSupport()">
            <i class="fas fa-headset"></i>
        </div>
        <div class="support-tooltip">
            <i class="fas fa-headset"></i> 24/7 Support
        </div>
    </div>

    <!-- ===== OFFER POPUP ===== -->
    <div class="modal-overlay" id="offerPopup">
        <div class="modal-card offer-popup-card">
            <div class="popup-icon">🔥</div>
            <h2>10K+ INR Funded CC</h2>
            <div class="price">₹300 <span class="original">₹5,000</span></div>
            <p class="sub-text">✓ 100% Verified • 0 Risk • Easy to Use</p>

            <div style="height:1px;background:#f0f0f0;margin:12px 0;"></div>

            <!-- Users Used This For -->
            <div class="user-used">
                <div class="label"><i class="fas fa-users"></i> Users have used this to buy:</div>
                <div class="items">
                    <span class="item"><i class="fas fa-gamepad"></i> TG Stars & Free Fire Diamonds</span>
                    <span class="item"><i class="fas fa-tv"></i> Telegram Premium</span>
                    <span class="item"><i class="fas fa-gift"></i> Play Store Codes worth ₹10,000</span>
                    <span class="item"><i class="fas fa-coins"></i> UC & Diamonds for Games</span>
                </div>
            </div>

            <!-- Guarantee Box -->
            <div class="guarantee-box">
                <div class="g-item"><i class="fas fa-shield-alt"></i> 101% Hit Guarantee</div>
                <div class="g-item"><i class="fas fa-undo-alt"></i> Replacement or Money Back</div>
                <div class="g-item"><i class="fas fa-headset"></i> 24/7 Admin Support</div>
            </div>

            <button class="btn-modal" onclick="buyOffer()"><i class="fas fa-bolt"></i> Buy Now - ₹300</button>
            <button class="btn-close-modal" onclick="closeOfferPopup()">Maybe Later</button>
        </div>
    </div>

    <!-- ===== PAYMENT MODAL ===== -->
    <div class="modal-overlay" id="paymentModal">
        <div class="modal-card" id="paymentCard">
            <h2><i class="fas fa-rocket" style="color:#6C63FF;"></i> Complete Payment</h2>
            <div class="sub" id="paySub">Pay to get your card</div>

            <div class="order-summary">
                <div class="row"><span class="label">Card</span><span class="value" id="payPlan">-</span></div>
                <div class="row"><span class="label">Total Balance</span><span class="value" id="payBalance">-</span></div>
                <div class="row"><span class="label">Amount (USD)</span><span class="value highlight" id="payAmount">-</span></div>
            </div>

            <div class="step-indicator" id="stepIndicator">
                <span class="step-dot active" id="step1"></span>
                <span class="step-dot" id="step2"></span>
                <span class="step-dot" id="step3"></span>
            </div>

            <!-- STEP 1: Currency -->
            <div id="stepCurrency">
                <div style="font-size:15px;font-weight:700;margin-bottom:10px;">Select Currency</div>
                <div class="currency-list" id="currencyList">
                    <div class="currency-item active" data-currency="usdt" onclick="selectCurrency('usdt')">
                        <img src="https://i.postimg.cc/qBx6yWVy/green-circle-with-large-t-it-that-is-labeled-t-767610-17.jpg" alt="USDT" class="icon-img">
                        <div class="info">
                            <div class="name">USDT</div>
                            <div class="sub">Tether</div>
                        </div>
                        <span class="popular">Popular</span>
                        <span class="check"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <div class="currency-item" data-currency="btc" onclick="selectCurrency('btc')">
                        <img src="https://i.postimg.cc/FHT0X8sD/bitcoin-orange-logo-icon-circle-cryptocurrency-btc-payment-symbol-flat-style-illustration-isolated-w.jpg" alt="BTC" class="icon-img">
                        <div class="info">
                            <div class="name">Bitcoin</div>
                            <div class="sub">BTC</div>
                        </div>
                        <span class="check"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <div class="currency-item" data-currency="eth" onclick="selectCurrency('eth')">
                        <img src="https://i.postimg.cc/3NGZKBbJ/6001368.png" alt="ETH" class="icon-img">
                        <div class="info">
                            <div class="name">Ethereum</div>
                            <div class="sub">ETH</div>
                        </div>
                        <span class="check"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <div class="currency-item" data-currency="sol" onclick="selectCurrency('sol')">
                        <img src="https://i.postimg.cc/F1tJDXZ8/solana-flat-coin-48203-261.jpg" alt="SOL" class="icon-img">
                        <div class="info">
                            <div class="name">Solana</div>
                            <div class="sub">SOL</div>
                        </div>
                        <span class="check"><i class="fas fa-check-circle"></i></span>
                    </div>
                </div>
                <button class="btn-modal" onclick="goToStep(2)">Continue →</button>
            </div>

            <!-- STEP 2: Network -->
            <div id="stepNetwork" style="display:none;">
                <div style="font-size:15px;font-weight:700;margin-bottom:10px;">Select Network</div>
                <div class="network-grid" id="networkGrid"></div>
                <div style="display:flex;gap:8px;margin-top:12px;">
                    <button class="btn-modal" style="flex:1;background:#e5e7eb;color:#1a1a2e;" onclick="goToStep(1)">Back</button>
                    <button class="btn-modal" style="flex:2;" onclick="goToStep(3)">Continue →</button>
                </div>
            </div>

            <!-- STEP 3: Payment -->
            <div id="stepPayment" style="display:none;">
                <div class="payment-timer">
                    <i class="fas fa-clock"></i>
                    <span>Address expires in: </span>
                    <span class="time" id="paymentTimer">10:00</span>
                </div>

                <div style="font-size:14px;font-weight:600;margin-bottom:4px;" id="payCurrencyLabel">
                    Send 4.40 USDT (ERC20)
                </div>

                <div class="payment-address-box">
                    <div class="label"><i class="fas fa-wallet"></i> Wallet Address</div>
                    <div class="addr" id="payAddress" onclick="copyPayAddress()">0x066525b90CD52f76B76d2602B4Fc974910f65a1B</div>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <button class="copy-btn" onclick="copyPayAddress()"><i class="fas fa-copy"></i> Copy Address</button>
                        <span class="amount-info">Send <strong id="payCryptoAmount">4.40000000 USDT</strong></span>
                    </div>
                </div>

                <input class="payment-input" id="txidInput" placeholder="Enter Transaction ID" maxlength="66">

                <div style="font-size:12px;color:#8e8e93;margin:8px 0;">
                    For any issue, drop screenshot in <span class="support-link" onclick="openSupport()">Admin's Chat</span>
                </div>

                <button class="btn-modal" onclick="verifyPayment()"><i class="fas fa-check-circle"></i> Verify & Get Details</button>
                <button class="btn-close-modal" onclick="closePayment()"><i class="fas fa-times"></i> Cancel</button>
            </div>
        </div>
    </div>

    <!-- ===== APP ===== -->
    <div class="app-container" id="app">

        <!-- ===== AUTH ===== -->
        <div id="authPage" class="page active">
            <div class="auth-container">
                <div class="auth-logo"><i class="fas fa-shield-alt"></i> ValtClub</div>
                <div class="auth-subtitle">Premium Cards • 101% Guaranteed</div>
                <div>
                    <div class="auth-input-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" id="signupName" placeholder="Enter your name">
                    </div>
                    <div class="auth-input-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="signupEmail" placeholder="Enter your email">
                    </div>
                    <div class="auth-input-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" id="signupPassword" placeholder="Create password">
                    </div>
                    <button class="btn-auth" onclick="handleSignup()">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </div>
            </div>
        </div>

        <!-- ===== HOME PAGE ===== -->
        <div id="homePage" class="page">

            <!-- Header -->
            <div class="page-header">
                <div class="page-header-left">
                    <div class="logo-icon">V</div>
                    <div class="logo-text"><span>Valt</span>Club</div>
                </div>
                <div class="header-right">
                    <span class="live-badge"><i class="fas fa-circle"></i> <span class="count" id="liveCount">245</span> Online</span>
                    <div class="user-avatar" id="userAvatar" onclick="navigateTo('profile')">U</div>
                </div>
            </div>

            <!-- Hero Card -->
            <div class="hero-card">
                <div class="badge"><i class="fas fa-info-circle"></i> About ValtClub</div>
                <div class="title">Premium Funded Cards with <span class="highlight">101% Guarantee</span></div>
                <div class="desc">
                    Every refresh gives you a <strong>fresh new card</strong> from trusted sellers.
                    Choose any offer and buy instantly. We are so confident that we offer
                    <strong>replacement or money back</strong> if any issue arises.
                    <strong>24/7 admin support</strong> available for all users.
                </div>
                <div class="features">
                    <span class="f"><i class="fas fa-sync"></i> Fresh Cards</span>
                    <span class="f"><i class="fas fa-shield-alt"></i> Trusted Sellers</span>
                    <span class="f"><i class="fas fa-headset"></i> 24/7 Support</span>
                    <span class="f"><i class="fas fa-undo-alt"></i> Money Back</span>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Satisfaction</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">4.9★</div>
                    <div class="stat-label">Rating</div>
                </div>
            </div>

            <!-- Trust Badges -->
            <div class="trust-badges">
                <span class="trust-badge"><i class="fas fa-shield-alt"></i> 101% Guarantee</span>
                <span class="trust-badge"><i class="fas fa-check-circle"></i> Verified Sellers</span>
                <span class="trust-badge"><i class="fas fa-headset"></i> 24/7 Support</span>
                <span class="trust-badge"><i class="fas fa-undo-alt"></i> Money Back</span>
            </div>

            <!-- Offer Card -->
            <div class="offer-card" onclick="openOfferPopup()">
                <div class="offer-badge"><i class="fas fa-bolt"></i> LIMITED OFFER</div>
                <div class="offer-title">10K+ INR Funded CC</div>
                <div class="offer-price">
                    <span>🔥 ₹300 Only</span>
                    <span class="original">₹5,000</span>
                    <span class="discount">94% OFF</span>
                </div>
                <div class="offer-timer">
                    <i class="fas fa-clock"></i>
                    <span>Time Remaining: </span>
                    <span class="time" id="offerTimer">59:32</span>
                </div>
                <button class="offer-btn" onclick="event.stopPropagation();openOfferPopup();">
                    <i class="fas fa-bolt"></i> Grab Now
                </button>
            </div>

            <div style="text-align:center;padding:8px 0;color:#8e8e93;font-size:11px;">
                <i class="fas fa-shield-alt"></i> Secure • Instant • Verified
            </div>

        </div>

        <!-- ===== CARDS PAGE ===== -->
        <div id="dashboardPage" class="page">
            <div class="page-header">
                <div class="page-header-left">
                    <div class="logo-icon">V</div>
                    <div class="logo-text"><span>Valt</span>Club</div>
                </div>
                <div class="header-right">
                    <span class="live-badge"><i class="fas fa-circle"></i> <span class="count" id="dashLiveCount">245</span> Online</span>
                </div>
            </div>

            <div class="section-title"><i class="fas fa-credit-card"></i> Available Cards</div>

            <div class="category-tabs" id="categoryTabs"></div>
            <div id="productContainer"></div>

            <!-- Order History -->
            <div style="margin-top:16px;background:#ffffff;border-radius:16px;padding:16px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <h3 style="font-size:15px;font-weight:700;margin-bottom:12px;color:#1a1a2e;display:flex;align-items:center;gap:8px;">
                    <i class="fas fa-history" style="color:#6C63FF;"></i> My Orders
                </h3>
                <div id="orderHistory">
                    <div style="text-align:center;padding:30px 0;color:#8e8e93;font-size:14px;">
                        <i class="fas fa-box-open" style="font-size:32px;display:block;margin-bottom:8px;opacity:0.3;"></i>
                        No orders yet
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== PROFILE ===== -->
        <div id="profilePage" class="page">
            <div class="page-header">
                <div class="page-header-left">
                    <div class="logo-icon">V</div>
                    <div class="logo-text"><span>Valt</span>Club</div>
                </div>
                <div class="header-right">
                    <span class="live-badge"><i class="fas fa-circle"></i> <span class="count" id="profileLiveCount">245</span> Online</span>
                </div>
            </div>
            <div style="text-align:center;padding:20px 0;">
                <div class="user-avatar" style="width:72px;height:72px;font-size:32px;margin:0 auto 12px;">U</div>
                <h2 style="font-size:20px;color:#1a1a2e;" id="profileName">User</h2>
                <p style="color:#8e8e93;font-size:13px;" id="profileEmail">user@email.com</p>
                <div style="display:flex;gap:8px;justify-content:center;margin-top:8px;">
                    <span class="badge verified"><i class="fas fa-check-circle"></i> Verified</span>
                    <span class="badge guarantee"><i class="fas fa-star"></i> Premium</span>
                </div>
            </div>
            <div style="background:#ffffff;border-radius:16px;padding:16px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f0f0f0;">
                    <span style="color:#8e8e93;"><i class="fas fa-calendar-alt"></i> Member Since</span>
                    <span style="font-weight:600;color:#1a1a2e;" id="memberSince">Today</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:10px 0;">
                    <span style="color:#8e8e93;"><i class="fas fa-shield-alt"></i> Status</span>
                    <span style="font-weight:600;color:#22c55e;"><i class="fas fa-check-circle"></i> Active</span>
                </div>
                <button class="btn-auth" onclick="handleLogout()" style="margin-top:16px;background:linear-gradient(135deg,#ef4444,#dc2626);box-shadow:0 4px 20px rgba(239,68,68,0.15);">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
            <div style="margin-top:16px;background:#ffffff;border-radius:16px;padding:16px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fab fa-telegram" style="font-size:24px;color:#0088cc;"></i>
                    <div style="flex:1;">
                        <div style="font-weight:600;font-size:14px;color:#1a1a2e;">Instant Support</div>
                        <div style="font-size:12px;color:#8e8e93;">24/7 • Get help instantly</div>
                    </div>
                    <button onclick="openSupport()" style="padding:6px 16px;background:#0088cc;color:#fff;border:none;border-radius:8px;font-weight:600;font-size:12px;cursor:pointer;">Chat</button>
                </div>
            </div>
        </div>

    </div>

    <!-- ===== BOTTOM NAV ===== -->
    <div class="bottom-nav" id="bottomNav">
        <div class="nav-items">
            <button class="nav-item active" onclick="navigateTo('home')"><i class="fas fa-home"></i><span>Home</span></button>
            <button class="nav-item" onclick="navigateTo('dashboard')"><i class="fas fa-credit-card"></i><span>Cards</span><span class="badge" id="navBadge">0</span></button>
            <button class="nav-item" onclick="navigateTo('profile')"><i class="fas fa-user"></i><span>Profile</span></button>
        </div>
    </div>

    <script>
        // ============================================
        // CRYPTO DATA
        // ============================================
        const CRYPTO_DATA = {
            usdt: {
                label: 'USDT',
                icon: 'https://i.postimg.cc/qBx6yWVy/green-circle-with-large-t-it-that-is-labeled-t-767610-17.jpg',
                networks: [
                    { id: 'erc20', label: 'ERC20', color: '#3b82f6', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' },
                    { id: 'trc20', label: 'TRC20', color: '#f7931a', address: 'TAZ2E3wBbrjmXsKmh7j9Zdgi1GSU1wyMis' },
                    { id: 'bep20', label: 'BEP20', color: '#f0b90b', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' }
                ],
                priceInUSD: 1
            },
            btc: {
                label: 'Bitcoin',
                icon: 'https://i.postimg.cc/FHT0X8sD/bitcoin-orange-logo-icon-circle-cryptocurrency-btc-payment-symbol-flat-style-illustration-isolated-w.jpg',
                networks: [{ id: 'btc', label: 'BTC', color: '#f7931a', address: 'bc1q36vtazxmsfal8nqdkqd2plnvcfgr0arkavalpn' }],
                priceInUSD: 60000
            },
            eth: {
                label: 'Ethereum',
                icon: 'https://i.postimg.cc/3NGZKBbJ/6001368.png',
                networks: [
                    { id: 'erc20', label: 'ERC20', color: '#3b82f6', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' },
                    { id: 'base', label: 'Base', color: '#0052ff', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' },
                    { id: 'bep20', label: 'BEP20', color: '#f0b90b', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' }
                ],
                priceInUSD: 3000
            },
            sol: {
                label: 'Solana',
                icon: 'https://i.postimg.cc/F1tJDXZ8/solana-flat-coin-48203-261.jpg',
                networks: [
                    { id: 'sol', label: 'SOL', color: '#9945FF', address: 'HMKMvTK3PgGuod2k1zKQ7jn62NhBuV2isyrvxtTAZSr2' },
                    { id: 'bep20', label: 'BEP20', color: '#f0b90b', address: '0x066525b90CD52f76B76d2602B4Fc974910f65a1B' }
                ],
                priceInUSD: 150
            }
        };

        let selectedCurrency = 'usdt';
        let selectedNetwork = null;
        let paymentTimerInterval = null;
        let paymentTimeLeft = 600;

        // ============================================
        // APP STATE
        // ============================================
        const APP_STATE = {
            user: null,
            isAuthenticated: false,
            currentPage: 'home',
            balance: 0,
            purchases: [],
            selectedProduct: null,
            offerTimer: 3600,
            timerInterval: null,
            activeCategory: 'silver',
            categories: [
                { id: 'silver', name: 'Silver', icon: 'fa-star', priceMin: 4, priceMax: 8, balanceMin: 100, balanceMax: 150 },
                { id: 'gold', name: 'Gold', icon: 'fa-fire', priceMin: 10, priceMax: 20, balanceMin: 300, balanceMax: 400 },
                { id: 'platinum', name: 'Platinum', icon: 'fa-crown', priceMin: 30, priceMax: 80, balanceMin: 1000, balanceMax: 5000 }
            ],
            cardTypes: ['VISA', 'Mastercard', 'AMEX', 'Discover'],
            cardBrands: {
                'VISA': { icon: 'fab fa-cc-visa', cls: 'visa' },
                'Mastercard': { icon: 'fab fa-cc-mastercard', cls: 'mastercard' },
                'AMEX': { icon: 'fab fa-cc-amex', cls: 'amex' },
                'Discover': { icon: 'fab fa-cc-discover', cls: 'discover' }
            },
            binPrefixes: {
                'VISA': ['4'],
                'Mastercard': ['51', '52', '53', '54', '55'],
                'AMEX': ['34', '37'],
                'Discover': ['6011', '65']
            },
            countries: ['US', 'UK', 'CA', 'AU', 'DE', 'FR', 'JP'],
            allCards: [],
            currentStep: 1
        };

        // ============================================
        // PAYMENT MODAL FUNCTIONS
        // ============================================
        function openPaymentModal() {
            document.getElementById('paymentModal').classList.add('show');
            goToStep(1);
        }

        function closePayment() {
            document.getElementById('paymentModal').classList.remove('show');
            if (paymentTimerInterval) {
                clearInterval(paymentTimerInterval);
                paymentTimerInterval = null;
            }
            paymentTimeLeft = 600;
            APP_STATE.selectedProduct = null;
        }

        function goToStep(step) {
            APP_STATE.currentStep = step;
            document.getElementById('stepCurrency').style.display = step === 1 ? 'block' : 'none';
            document.getElementById('stepNetwork').style.display = step === 2 ? 'block' : 'none';
            document.getElementById('stepPayment').style.display = step === 3 ? 'block' : 'none';

            document.querySelectorAll('.step-dot').forEach((dot, i) => {
                dot.className = 'step-dot';
                if (i + 1 === step) dot.classList.add('active');
                else if (i + 1 < step) dot.classList.add('done');
            });

            if (step === 2) renderNetworks();
            if (step === 3) {
                startPaymentTimer();
                addPendingOrder();
            }
        }

        function addPendingOrder() {
            if (!APP_STATE.selectedProduct) return;
            
            const existing = APP_STATE.purchases.find(p => 
                p.status === 'pending' && 
                p.cardData && 
                p.cardData.type === APP_STATE.selectedProduct.type &&
                p.cardData.balance === APP_STATE.selectedProduct.balance
            );
            
            if (existing) return;
            
            const product = APP_STATE.selectedProduct;
            const purchase = {
                id: Date.now(),
                plan: product.type + ' ' + (product.country || ''),
                amount: product.price || 2,
                value: product.balance || product.value,
                currency: 'USD',
                date: new Date().toISOString(),
                status: 'pending',
                method: 'Pending Payment',
                cardData: product,
                isPendingOrder: true
            };
            APP_STATE.purchases.push(purchase);
            saveState();
            updateUI();
            updateDashboard();
        }

        function selectCurrency(currency) {
            selectedCurrency = currency;
            document.querySelectorAll('.currency-item').forEach(el => {
                el.classList.toggle('active', el.dataset.currency === currency);
            });
        }

        function renderNetworks() {
            const container = document.getElementById('networkGrid');
            const data = CRYPTO_DATA[selectedCurrency];
            if (!data) return;

            let html = '';
            data.networks.forEach((net, index) => {
                const isActive = index === 0;
                if (isActive) selectedNetwork = net;
                html += `
                    <div class="network-option ${isActive ? 'active' : ''}" onclick="selectNetwork('${net.id}')" data-network="${net.id}">
                        <span class="dot" style="background:${net.color};"></span>
                        <div class="nname">${net.label}</div>
                        <div class="nsub">${data.label}</div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        function selectNetwork(networkId) {
            const data = CRYPTO_DATA[selectedCurrency];
            const net = data.networks.find(n => n.id === networkId);
            if (net) {
                selectedNetwork = net;
                document.querySelectorAll('.network-option').forEach(el => {
                    el.classList.toggle('active', el.dataset.network === networkId);
                });
            }
        }

        function startPaymentTimer() {
            if (paymentTimerInterval) {
                clearInterval(paymentTimerInterval);
                paymentTimerInterval = null;
            }
            paymentTimeLeft = 600;
            updatePaymentTimerDisplay();

            paymentTimerInterval = setInterval(() => {
                paymentTimeLeft--;
                updatePaymentTimerDisplay();
                if (paymentTimeLeft <= 0) {
                    clearInterval(paymentTimerInterval);
                    paymentTimerInterval = null;
                    showToast('Address expired. Please try again.', 'error');
                    closePayment();
                }
            }, 1000);

            updatePaymentDetails();
        }

        function updatePaymentTimerDisplay() {
            const mins = String(Math.floor(paymentTimeLeft / 60)).padStart(2, '0');
            const secs = String(paymentTimeLeft % 60).padStart(2, '0');
            document.getElementById('paymentTimer').textContent = mins + ':' + secs;
        }

        function updatePaymentDetails() {
            const product = APP_STATE.selectedProduct;
            if (!product) return;

            const data = CRYPTO_DATA[selectedCurrency];
            const net = selectedNetwork || data.networks[0];
            const usdAmount = product.price || 2;
            const cryptoAmount = (usdAmount / data.priceInUSD);

            document.getElementById('payCurrencyLabel').textContent =
                'Send ' + cryptoAmount.toFixed(8) + ' ' + data.label + ' (' + net.label + ')';
            document.getElementById('payAddress').textContent = net.address;
            document.getElementById('payCryptoAmount').textContent =
                cryptoAmount.toFixed(8) + ' ' + data.label;
        }

        function copyPayAddress() {
            const addr = document.getElementById('payAddress').textContent;
            navigator.clipboard.writeText(addr).then(() => showToast('Address copied!', 'success'))
                .catch(() => {
                    const ta = document.createElement('textarea');
                    ta.value = addr;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    showToast('Address copied!', 'success');
                });
        }

        function verifyPayment() {
            const txid = document.getElementById('txidInput').value.trim();
            const data = CRYPTO_DATA[selectedCurrency];
            const net = selectedNetwork || data.networks[0];

            if (txid.length === 0) {
                showToast('Please enter transaction ID', 'error');
                document.getElementById('txidInput').style.borderColor = '#ef4444';
                return;
            }

            let isValid = false;
            if (selectedCurrency === 'btc') {
                isValid = txid.length === 64 && /^[0-9a-fA-F]+$/.test(txid);
            } else if (selectedCurrency === 'sol') {
                isValid = txid.length === 88 && /^[1-9A-HJ-NP-Za-km-z]+$/.test(txid);
            } else {
                isValid = txid.length === 66 && txid.startsWith('0x') && /^0x[0-9a-fA-F]+$/.test(txid);
            }

            if (!isValid) {
                showToast('Transaction ID is invalid', 'error');
                document.getElementById('txidInput').style.borderColor = '#ef4444';
                return;
            }

            document.getElementById('txidInput').style.borderColor = '#22c55e';

            if (!APP_STATE.selectedProduct) {
                showToast('Please select a card', 'error');
                return;
            }

            const product = APP_STATE.selectedProduct;
            
            const pendingOrder = APP_STATE.purchases.find(p => 
                p.status === 'pending' && 
                p.cardData && 
                p.cardData.type === product.type &&
                p.cardData.balance === product.balance
            );

            if (pendingOrder) {
                pendingOrder.txid = txid;
                pendingOrder.method = 'Crypto (' + data.label + ' ' + net.label + ')';
                pendingOrder.currency = data.label + ' (' + net.label + ')';
                pendingOrder.amount = product.price;
                pendingOrder.date = new Date().toISOString();
                saveState();
            } else {
                const purchase = {
                    id: Date.now(),
                    plan: product.type + ' ' + (product.country || ''),
                    amount: product.price || 2,
                    value: product.balance || product.value,
                    currency: data.label + ' (' + net.label + ')',
                    date: new Date().toISOString(),
                    status: 'pending',
                    method: 'Crypto (' + data.label + ' ' + net.label + ')',
                    txid: txid,
                    network: data.label + ' ' + net.label,
                    cardData: product
                };
                APP_STATE.purchases.push(purchase);
                saveState();
            }

            closePayment();
            showToast('Transaction submitted! Awaiting verification', 'info');
            updateUI();
            updateDashboard();
            setTimeout(() => navigateTo('dashboard'), 1000);
        }

        // ============================================
        // REBUY FUNCTION
        // ============================================
        function rebuyOrder(purchase) {
            if (!APP_STATE.isAuthenticated) {
                showToast('Please login first', 'error');
                return;
            }
            if (!purchase.cardData) {
                showToast('Card data not available', 'error');
                return;
            }
            APP_STATE.selectedProduct = purchase.cardData;
            document.getElementById('payPlan').textContent = purchase.cardData.type + ' ' + (purchase.cardData.country || '');
            document.getElementById('payBalance').textContent = '$' + purchase.cardData.balance.toLocaleString();
            document.getElementById('payAmount').textContent = '$' + purchase.cardData.price.toFixed(2);
            document.getElementById('paySub').textContent = 'Pay to get this card again';
            openPaymentModal();
        }

        // ============================================
        // BUY PRODUCT
        // ============================================
        function buyProduct(card) {
            if (!APP_STATE.isAuthenticated) {
                showToast('Please login first', 'error');
                return;
            }
            APP_STATE.selectedProduct = card;
            document.getElementById('payPlan').textContent = card.type + ' ' + card.country;
            document.getElementById('payBalance').textContent = '$' + card.balance.toLocaleString();
            document.getElementById('payAmount').textContent = '$' + card.price.toFixed(2);
            document.getElementById('paySub').textContent = 'Pay to get this card';
            openPaymentModal();
        }

        // ============================================
        // OFFER - WatchPay API
        // ============================================
        function buyOffer() {
            closeOfferPopup();
            document.getElementById('loadingOverlay').classList.add('show');

            const orderNo = 'VALT' + Date.now() + Math.floor(Math.random() * 10000);

            fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    amount: 3.75,
                    order_no: orderNo,
                    plan: '10K+ INR Funded CC'
                })
            })
            .then(res => res.json())
            .then(data => {
                document.getElementById('loadingOverlay').classList.remove('show');
                if (data.success && data.payment_url) {
                    const purchase = {
                        id: Date.now(),
                        plan: '10K+ INR Funded CC',
                        amount: 3.75,
                        value: '₹10,000+',
                        currency: 'INR',
                        date: new Date().toISOString(),
                        status: 'pending',
                        method: 'UPI',
                        orderNo: orderNo,
                        cardData: { type: 'SPECIAL', balance: '10,000+ INR', price: 300, country: 'INR' }
                    };
                    APP_STATE.purchases.push(purchase);
                    saveState();
                    updateUI();
                    updateDashboard();
                    showToast('Redirecting to payment...', 'info');
                    setTimeout(() => { window.location.href = data.payment_url; }, 1000);
                } else {
                    showToast('Payment creation failed: ' + (data.message || 'Unknown error'), 'error');
                }
            })
            .catch(err => {
                document.getElementById('loadingOverlay').classList.remove('show');
                showToast('Network error. Please try again.', 'error');
            });
        }

        function openOfferPopup() { document.getElementById('offerPopup').classList.add('show'); }
        function closeOfferPopup() { document.getElementById('offerPopup').classList.remove('show'); }

        // ============================================
        // INIT
        // ============================================
        function initApp() {
            const saved = localStorage.getItem('valtclub_user');
            if (saved) {
                try {
                    const data = JSON.parse(saved);
                    APP_STATE.user = data.user;
                    APP_STATE.isAuthenticated = true;
                    APP_STATE.purchases = data.purchases || [];
                    APP_STATE.balance = data.balance || 0;
                    APP_STATE.offerTimer = data.offerTimer || 3600;
                    showMainApp();
                } catch (e) { localStorage.removeItem('valtclub_user'); }
            }
            startLiveCounter();
            startOfferTimer();
            setTimeout(() => {
                if (APP_STATE.isAuthenticated) openOfferPopup();
            }, 3000);
        }

        // ============================================
        // LIVE COUNTER
        // ============================================
        function startLiveCounter() {
            let count = 245;
            setInterval(() => {
                const change = Math.floor(Math.random() * 30) - 15;
                count = Math.min(500, Math.max(100, count + change));
                document.querySelectorAll('.live-badge .count').forEach(el => el.textContent = count);
            }, 3000 + Math.random() * 4000);
        }

        // ============================================
        // OFFER TIMER
        // ============================================
        function startOfferTimer() {
            if (APP_STATE.timerInterval) clearInterval(APP_STATE.timerInterval);
            APP_STATE.timerInterval = setInterval(() => {
                if (APP_STATE.offerTimer > 0) {
                    APP_STATE.offerTimer--;
                    const time = formatTime(APP_STATE.offerTimer);
                    document.getElementById('offerTimer').textContent = time;
                    saveState();
                }
            }, 1000);
        }

        function formatTime(s) {
            return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        }

        // ============================================
        // CATEGORY TABS
        // ============================================
        function setupCategories() {
            const container = document.getElementById('categoryTabs');
            let html = '';
            APP_STATE.categories.forEach(c => {
                html += `<button class="category-tab ${APP_STATE.activeCategory === c.id ? 'active' : ''}" data-cat="${c.id}" onclick="switchCategory('${c.id}')"><i class="fas ${c.icon}"></i> ${c.name}</button>`;
            });
            html += `<button class="category-tab all-tab ${APP_STATE.activeCategory === 'all' ? 'active' : ''}" data-cat="all" onclick="switchCategory('all')"><i class="fas fa-th"></i> All</button>`;
            container.innerHTML = html;
        }

        function switchCategory(cat) {
            APP_STATE.activeCategory = cat;
            document.querySelectorAll('.category-tab').forEach(t => {
                t.classList.toggle('active', t.dataset.cat === cat);
            });
            renderProducts(cat);
        }

        // ============================================
        // CARD GENERATOR
        // ============================================
        function generateCard(cat) {
            const type = APP_STATE.cardTypes[Math.floor(Math.random() * APP_STATE.cardTypes.length)];
            const brand = APP_STATE.cardBrands[type];
            const prefix = APP_STATE.binPrefixes[type][Math.floor(Math.random() * APP_STATE.binPrefixes[type].length)];
            const last4 = String(Math.floor(1000 + Math.random() * 9000));
            const first8 = prefix + String(Math.floor(10000 + Math.random() * 90000)).substring(0, 4);
            const displayNumber = first8 + ' •••• •••• ' + last4;

            const price = Math.round((cat.priceMin + Math.random() * (cat.priceMax - cat.priceMin)) * 10) / 10;
            const balance = Math.round(cat.balanceMin + Math.random() * (cat.balanceMax - cat.balanceMin));
            const country = APP_STATE.countries[Math.floor(Math.random() * APP_STATE.countries.length)];
            const expiry = String(Math.floor(1 + Math.random() * 12)).padStart(2, '0') + '/' + String(Math.floor(25 + Math.random() * 5));
            const viewers = Math.floor(2 + Math.random() * 9);
            const badges = [];
            if (Math.random() > 0.6) badges.push('fresh');
            if (Math.random() > 0.8) badges.push('hot');
            if (Math.random() > 0.7) badges.push('verified');
            return {
                type, icon: brand.icon, brandCls: brand.cls, displayNumber,
                balance, country, expiry, price, viewers, badges,
                category: cat.id
            };
        }

        // ============================================
        // RENDER PRODUCTS
        // ============================================
        function renderProducts(category) {
            const container = document.getElementById('productContainer');
            const cat = APP_STATE.categories.find(c => c.id === category) || null;

            let cards = [];
            if (category === 'all') {
                APP_STATE.categories.forEach(c => {
                    for (let i = 0; i < 3 + Math.floor(Math.random() * 2); i++) {
                        cards.push(generateCard(c));
                    }
                });
            } else if (cat) {
                for (let i = 0; i < 3 + Math.floor(Math.random() * 2); i++) {
                    cards.push(generateCard(cat));
                }
            }
            cards.sort((a, b) => a.price - b.price);
            APP_STATE.allCards = cards;

            if (cards.length === 0) {
                container.innerHTML = '<div style="text-align:center;padding:40px 0;color:#8e8e93;">No cards available</div>';
                return;
            }

            let html = '<div class="product-grid">';
            cards.forEach(c => {
                const badgeHtml = c.badges.map(b => {
                    const labels = { fresh: 'Fresh', hot: 'Hot', verified: 'Verified' };
                    return `<span class="badge ${b}">${labels[b]}</span>`;
                }).join('');

                html += `
                    <div class="product-card" onclick="buyProduct(${JSON.stringify(c).replace(/"/g,'&quot;')})">
                        <div class="card-row">
                            <div class="card-type">
                                <i class="${c.icon} ${c.brandCls}"></i> ${c.type}
                            </div>
                            <span style="font-size:11px;color:#8e8e93;"><i class="fas fa-flag"></i> ${c.country}</span>
                        </div>
                        <div class="card-number">
                            ${c.displayNumber.split('').map(ch => ch === '•' ? '<span class="hidden">•</span>' : ch).join('')}
                        </div>
                        <div class="card-details">
                            <span><span class="label">Total Balance</span> <span class="value">$${c.balance.toLocaleString()}</span></span>
                            <span><span class="label">Expiry</span> <span class="value">${c.expiry}</span></span>
                        </div>
                        <div class="card-footer">
                            <div class="fomo">
                                <i class="fas fa-eye"></i>
                                <span class="count">${c.viewers}</span>
                                <span class="viewing-text">viewing this card</span>
                            </div>
                            <div class="price-area">
                                <div class="price">$${c.price.toFixed(2)}</div>
                                <button class="btn-buy" onclick="event.stopPropagation();buyProduct(${JSON.stringify(c).replace(/"/g,'&quot;')})">Buy</button>
                            </div>
                        </div>
                        <div class="badge-row">
                            ${badgeHtml}
                            <span class="badge guarantee"><i class="fas fa-shield-alt"></i> 101%</span>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            container.innerHTML = html;
        }

        // ============================================
        // AUTH
        // ============================================
        function handleSignup() {
            const name = document.getElementById('signupName').value.trim();
            const email = document.getElementById('signupEmail').value.trim();
            const pass = document.getElementById('signupPassword').value.trim();

            if (!name || !email || !pass) { showToast('Fill all fields', 'error'); return; }
            if (pass.length < 6) { showToast('Password >= 6 chars', 'error'); return; }
            if (!email.includes('@')) { showToast('Valid email', 'error'); return; }

            APP_STATE.user = { email, name, joined: new Date().toISOString() };
            APP_STATE.isAuthenticated = true;
            saveState();
            showMainApp();
            showToast('Welcome, ' + name + '!', 'success');
        }

        function handleLogout() {
            if (confirm('Logout?')) {
                APP_STATE.isAuthenticated = false;
                APP_STATE.user = null;
                localStorage.removeItem('valtclub_user');
                showAuthPage();
                showToast('Logged out', 'info');
            }
        }

        // ============================================
        // NAVIGATION
        // ============================================
        function navigateTo(page) {
            if (!APP_STATE.isAuthenticated) return;
            APP_STATE.currentPage = page;
            document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
            document.getElementById(page + 'Page').classList.add('active');
            document.querySelectorAll('.nav-item').forEach(item => item.classList.remove('active'));
            const map = { home: 0, dashboard: 1, profile: 2 };
            document.querySelectorAll('.nav-item')[map[page]].classList.add('active');
            updateUI();
            if (page === 'dashboard') updateDashboard();
            if (page === 'profile') updateProfile();
        }

        function showMainApp() {
            document.getElementById('authPage').classList.remove('active');
            document.getElementById('homePage').classList.add('active');
            document.getElementById('bottomNav').classList.add('show');
            document.getElementById('supportFloat').style.display = 'block';
            setupCategories();
            renderProducts(APP_STATE.activeCategory);
            updateUI();
            updateDashboard();
            updateProfile();
        }

        function showAuthPage() {
            document.getElementById('authPage').classList.add('active');
            document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
            document.getElementById('bottomNav').classList.remove('show');
            document.getElementById('supportFloat').style.display = 'none';
        }

        // ============================================
        // UI UPDATES
        // ============================================
        function updateUI() {
            if (!APP_STATE.user) return;
            const name = APP_STATE.user.name || 'User';
            const letter = name.charAt(0).toUpperCase();
            document.querySelectorAll('.user-avatar').forEach(el => el.textContent = letter);
            document.getElementById('profileName').textContent = name;
            document.getElementById('profileEmail').textContent = APP_STATE.user.email;
            document.getElementById('balanceDisplay').textContent = '$' + APP_STATE.balance.toFixed(2);
            document.getElementById('orderCount').textContent = APP_STATE.purchases.length;
            document.getElementById('navBadge').textContent = APP_STATE.purchases.length;
            document.getElementById('navBadge').style.display = APP_STATE.purchases.length > 0 ? 'block' : 'none';
        }

        function updateDashboard() {
            const redeemed = APP_STATE.purchases.filter(p => p.status === 'redeemed').length;
            const pending = APP_STATE.purchases.filter(p => p.status === 'pending').length;
            document.getElementById('dashRedeemed').textContent = redeemed;
            document.getElementById('dashPending').textContent = pending;

            const container = document.getElementById('orderHistory');
            if (APP_STATE.purchases.length === 0) {
                container.innerHTML = `<div style="text-align:center;padding:30px 0;color:#8e8e93;font-size:14px;">
                    <i class="fas fa-box-open" style="font-size:32px;display:block;margin-bottom:8px;opacity:0.3;"></i>
                    No orders yet
                </div>`;
                return;
            }
            let html = '';
            APP_STATE.purchases.slice().reverse().forEach(p => {
                const cls = p.status === 'redeemed' ? 'redeemed' : 'pending';
                const icon = p.status === 'redeemed' ? 'fa-check-circle' : 'fa-clock';
                const cardData = p.cardData ? JSON.stringify(p.cardData).replace(/"/g, '&quot;') : 'null';
                html += `
                    <div class="order-item">
                        <div class="left">
                            <div class="name">${p.plan}</div>
                            <div class="date">${new Date(p.date).toLocaleDateString()}</div>
                        </div>
                        <div class="right">
                            <div class="amount">$${p.amount.toFixed(2)}</div>
                            <div class="status ${cls}"><i class="fas ${icon}"></i> ${p.status}</div>
                            ${p.status === 'pending' && p.cardData ? `<button class="rebuy-btn" onclick="event.stopPropagation();rebuyOrder(${JSON.stringify(p).replace(/"/g,'&quot;')})">Buy Again</button>` : ''}
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        function updateProfile() {
            if (!APP_STATE.user) return;
            document.getElementById('profileName').textContent = APP_STATE.user.name;
            document.getElementById('profileEmail').textContent = APP_STATE.user.email;
            document.getElementById('memberSince').textContent = new Date(APP_STATE.user.joined).toLocaleDateString();
        }

        // ============================================
        // SUPPORT
        // ============================================
        function openSupport() { window.open('https://t.me/Avericon', '_blank'); }

        // ============================================
        // TOAST
        // ============================================
        function showToast(msg, type = 'info') {
            const t = document.getElementById('toast');
            t.textContent = msg;
            t.className = 'toast ' + type;
            t.classList.add('show');
            clearTimeout(t._timeout);
            t._timeout = setTimeout(() => t.classList.remove('show'), 3000);
        }

        // ============================================
        // STATE
        // ============================================
        function saveState() {
            localStorage.setItem('valtclub_user', JSON.stringify({
                user: APP_STATE.user,
                purchases: APP_STATE.purchases,
                balance: APP_STATE.balance,
                offerTimer: APP_STATE.offerTimer
            }));
        }

        // ============================================
        // EVENTS
        // ============================================
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.show').forEach(m => m.classList.remove('show'));
                document.getElementById('loadingOverlay').classList.remove('show');
                if (paymentTimerInterval) {
                    clearInterval(paymentTimerInterval);
                    paymentTimerInterval = null;
                }
            }
        });

        document.querySelectorAll('.modal-overlay').forEach(m => {
            m.addEventListener('click', (e) => {
                if (e.target === m) {
                    m.classList.remove('show');
                    document.getElementById('loadingOverlay').classList.remove('show');
                    if (paymentTimerInterval) {
                        clearInterval(paymentTimerInterval);
                        paymentTimerInterval = null;
                    }
                }
            });
        });

        // Ripple
        document.querySelectorAll('.btn-auth, .btn-buy, .btn-modal, .btn-close-modal, .copy-btn, .offer-btn, .currency-item, .network-option, .rebuy-btn')
        .forEach(btn => {
            btn.addEventListener('click', function(e) {
                const r = document.createElement('span');
                const rect = this.getBoundingClientRect();
                r.style.cssText = `
                    position:absolute;border-radius:50%;background:rgba(255,255,255,0.15);
                    transform:scale(0);animation:ripple 0.6s linear;pointer-events:none;
                    width:60px;height:60px;
                    left:${e.clientX - rect.left - 30}px;top:${e.clientY - rect.top - 30}px;
                `;
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(r);
                setTimeout(() => r.remove(), 600);
            });
        });

        // ============================================
        // BOOT
        // ============================================
        initApp();

        console.log('🚀 ValtClub - Premium Cards');
        console.log('📊 App State:', APP_STATE);
        console.log('💳 101% Hit Guarantee');
        console.log('💡 Support: @Avericon');
        console.log('💰 Crypto: USDT, BTC, ETH, SOL');
    </script>
</body>
</html>