<?php

/**
 * The table of the CommonSight forum package: which thread belongs to which warning (key: SHA-256 of scope, layer and
 * item id), who created it and when (for the limit of X-WT-09). No foreign key to the thread: a deleted thread frees
 * the warning, the package checks the thread when it reads the row.
 */

use wcf\system\database\table\column\CharDatabaseTableColumn;
use wcf\system\database\table\column\NotNullInt10DatabaseTableColumn;
use wcf\system\database\table\column\ObjectIdDatabaseTableColumn;
use wcf\system\database\table\DatabaseTable;
use wcf\system\database\table\index\DatabaseTableIndex;
use wcf\system\database\table\index\DatabaseTablePrimaryIndex;

return [
    DatabaseTable::create('wcf1_commonsight_thread')
        ->columns([
            ObjectIdDatabaseTableColumn::create('creationID'),
            CharDatabaseTableColumn::create('warningKey')
                ->length(64)
                ->notNull(),
            NotNullInt10DatabaseTableColumn::create('threadID'),
            NotNullInt10DatabaseTableColumn::create('userID'),
            NotNullInt10DatabaseTableColumn::create('time'),
        ])
        ->indices([
            DatabaseTablePrimaryIndex::create()
                ->columns(['creationID']),
            DatabaseTableIndex::create('warningKey')
                ->columns(['warningKey']),
            DatabaseTableIndex::create('userTime')
                ->columns(['userID', 'time']),
        ]),
];
