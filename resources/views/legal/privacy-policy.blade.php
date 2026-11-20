<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Privacy Policy — {{ $company['name'] }}</title>
<style>
body { font-family: -apple-system, Segoe UI, Roboto, Arial, sans-serif; max-width: 780px; margin: 0 auto; padding: 40px 20px 80px; color: #1e293b; line-height: 1.7; }
h1 { color: #ff8300; font-size: 1.7rem; margin-bottom: 4px; }
.updated { color: #94a3b8; font-size: .85rem; margin-bottom: 32px; }
h2 { font-size: 1.15rem; color: #0f172a; margin-top: 32px; border-left: 4px solid #ff8300; padding-left: 10px; }
p, li { font-size: .95rem; color: #334155; }
a { color: #ff8300; }
.contact-box { background: #fff7ed; border: 1px solid #ffe4c4; border-radius: 10px; padding: 16px 20px; margin-top: 12px; }
footer { margin-top: 48px; font-size: .8rem; color: #94a3b8; text-align: center; border-top: 1px solid #f1f5f9; padding-top: 20px; }
</style>
<link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* Comfortaa everywhere (headings, tables, inputs, buttons, tracking codes). Icons are drawn in
   ::before pseudo-elements, which this selector doesn't touch, so Bootstrap Icons keep working. */
body, body *:not(.bi) { font-family: 'Comfortaa', -apple-system, BlinkMacSystemFont, sans-serif !important; }
</style>
</head>
<body>

<h1>Privacy Policy</h1>
<div class="updated">Last updated: {{ now()->format('d F Y') }}</div>

<p>{{ $company['name'] }} ("we", "our", or "us") operates a logistics and cargo forwarding business between China and Pakistan. This Privacy Policy explains how we collect, use, and protect information when you interact with us — including through our website, customer relationship management system, and messaging channels such as WhatsApp.</p>

<h2>1. Information We Collect</h2>
<p>When you use our services or contact us, we may collect:</p>
<ul>
    <li><strong>Contact information:</strong> your name, phone number, WhatsApp number, email address, and mailing/delivery address.</li>
    <li><strong>Shipment information:</strong> order details, tracking numbers, package descriptions, weight, and delivery status.</li>
    <li><strong>Communication records:</strong> messages exchanged with our team via WhatsApp, phone, or email, for customer service and record-keeping purposes.</li>
    <li><strong>Payment and invoicing information:</strong> billing details necessary to process payments for our services.</li>
</ul>

<h2>2. How We Use Your Information</h2>
<p>We use the information we collect to:</p>
<ul>
    <li>Process and track your shipments and orders.</li>
    <li>Communicate with you about your orders, invoices, and account via WhatsApp, phone, or email.</li>
    <li>Provide customer support and resolve inquiries or complaints.</li>
    <li>Maintain accurate business and financial records.</li>
    <li>Improve our services and internal operations.</li>
</ul>

<h2>3. WhatsApp Business Communication</h2>
<p>We use the WhatsApp Business Platform to communicate with customers about their shipments, invoices, and support requests. Messages sent to or received from our WhatsApp Business number are stored securely within our internal systems for the purpose of providing continuity of service to you. We do not use your WhatsApp conversation data for advertising or share it with third parties for marketing purposes.</p>

<h2>4. Data Sharing</h2>
<p>We do not sell your personal information. We may share limited information with:</p>
<ul>
    <li>Shipping and courier partners, strictly to fulfill delivery of your shipment.</li>
    <li>Payment processors, to complete transactions you have authorized.</li>
    <li>Government or regulatory authorities, where required by law (e.g. customs clearance).</li>
</ul>

<h2>5. Data Retention</h2>
<p>We retain customer and shipment records for as long as necessary to provide our services, comply with legal and tax obligations, and resolve any disputes.</p>

<h2>6. Data Security</h2>
<p>We take reasonable technical and organizational measures to protect your information from unauthorized access, loss, or misuse.</p>

<h2>7. Your Rights</h2>
<p>You may contact us at any time to ask what information we hold about you, to request corrections, or to request deletion of your data, subject to our legal and business record-keeping obligations.</p>

<h2>8. Contact Us</h2>
<div class="contact-box">
    <strong>{{ $company['name'] }}</strong><br>
    @if($company['address']){{ $company['address'] }}<br>@endif
    @if($company['phone'])Phone: {{ $company['phone'] }}<br>@endif
    @if($company['email'])Email: <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a><br>@endif
</div>

<h2>9. Changes to This Policy</h2>
<p>We may update this Privacy Policy from time to time. Changes will be posted on this page with an updated "Last updated" date.</p>

<footer>&copy; {{ now()->year }} {{ $company['name'] }}. All rights reserved.</footer>

</body>
</html>
