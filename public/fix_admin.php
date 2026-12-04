<?php
// Endpoint lama dinonaktifkan. Pengaturan ulang password hanya melalui administrator.
http_response_code(410);
exit('Endpoint tidak tersedia.');
