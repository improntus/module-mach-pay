# Changelog

Initial release

### 1.0.7 (2026-08-24)
* Compatibility with Adobe Commerce and Magento Open Source 2.4.9.
* Fixed `Cron/CleanQr.php`: the constructor created `$directory` and `$filesystem` as dynamic properties, deprecated since PHP 8.2 and an `Error` in PHP 9. `$directory` is now declared as `WriteInterface` and the already declared `$fileSystem` property is assigned instead of the misspelled `$filesystem`.
* Fixed `view/frontend/layout/machpay_order_pay.xml`: `referenceContainer` / `referenceBlock` were direct children of `<page>`, which does not validate against `page_configuration.xsd`. They are now wrapped in `<body>` (merged layout output is unchanged).
* Fixed `view/frontend/templates/pay.phtml`: the "Reject payment and return" `<button>` was never closed.

### 1.0.6 (2025-07-16)
* Compatibility with Adobe Commerce and Magento Open Source 2.4.8-p1

### 1.0.5 (2024-11-15)
* Add fix for validate payment for mobile transaction and redirect to success page

### 1.0.4 (2024-10-23)
* Resolve deprecated function to generate mach pay qr
* Added support for when MachPay is set to manual mode and order confirmation must be sent from the website

### 1.0.3 (2024-07-30)
* Add User-Agent to Request Transaction

### 1.0.2 (2024-07-30)
* Removes disabled configuration for admin via payment status

### 1.0.1 (2024-07-26)
* Adds changes on admin payment render

