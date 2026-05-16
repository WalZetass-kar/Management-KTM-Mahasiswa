<?php

http_response_code(404);
header('X-Robots-Tag: noindex, nofollow', true);
header('Content-Type: text/plain; charset=UTF-8');

echo 'Halaman tidak ditemukan.';
