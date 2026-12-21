<?php

declare(strict_types=1);

use ChurchCRM\Utils\SmtpPort;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(465, SmtpPort::resolve('smtp.hostinger.com', 'ssl'));
Assert::same(587, SmtpPort::resolve('smtp.gmail.com', 'tls'));
Assert::same(25, SmtpPort::resolve('mail.example.org', ''));
Assert::same(25, SmtpPort::resolve('mail.example.org', ' '));
Assert::same(465, SmtpPort::resolve(' smtp.hostinger.com ', ' SSL '));
Assert::same(2525, SmtpPort::resolve('smtp.example.org:2525', 'ssl'));
Assert::same(587, SmtpPort::resolve('smtp.example.org:587', ''));
Assert::same(465, SmtpPort::resolve('ssl://smtp.hostinger.com', 'ssl'));
Assert::same(465, SmtpPort::resolve('smtp.example.org:0', 'ssl'));
Assert::same(465, SmtpPort::resolve('smtp.example.org:70000', 'ssl'));
