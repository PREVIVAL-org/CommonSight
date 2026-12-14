<?php
require '/src/backend/vendor/autoload.php';
use CommonSight\Model\Http\{HttpRequest,HttpResponse};
use CommonSight\Plugin\Mowas\{MowasTextDetail,MowasMapper,NinaFeed};
use CommonSight\Plugin\Mowas\Record\MowasWarning;
$d = new MowasTextDetail(new CommonSight\Sdk\Source\JsonBody(), new CommonSight\Sdk\Text\TextCleaner());
foreach (file(__DIR__.'/ids.txt', FILE_IGNORE_NEW_LINES) as $id) {
  $w = new MowasWarning($id, 1, 't', null, null, 'Minor', NinaFeed::Lhp);
  $x = $d->extract($w, new HttpResponse(new HttpRequest('https://warnung.bund.de/','a','bbk-mowas'), 200, file_get_contents(__DIR__."/$id.json")));
  printf("%-45s area=%s | desc=%d instr=%d\n", substr($id,0,45), $x['area'] ?? 'NULL', strlen($x['description'] ?? ''), strlen($x['instruction'] ?? ''));
}
