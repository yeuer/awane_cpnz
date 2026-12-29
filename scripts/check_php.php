<?php
if(PHP_VERSION_ID<80400){fwrite(STDERR,"PHP 8.4+ diperlukan oleh dependency yang dikunci; gunakan PHP 8.5 Laragon.\n");exit(1);}
$required=['ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pdo','pdo_mysql','session','simplexml','tokenizer','xml','xmlreader','xmlwriter','zip'];
foreach($required as $ext)if(!extension_loaded($ext)){fwrite(STDERR,"Ekstensi PHP belum aktif: $ext. Periksa php.ini yang digunakan CLI.\n");exit(1);}
echo "PHP ".PHP_VERSION." dan ekstensi OK.\n";
