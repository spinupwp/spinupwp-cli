<?php

use GuzzleHttp\Psr7\Response;

beforeEach(function () {
    setTestConfigFile();

    $this->clientMock->shouldReceive('request')->with('GET', 'sites/1', [])->andReturn(
        new Response(200, [], json_encode(['data' => ['id' => 1, 'domain' => 'hellfishmedia.com']]))
    );
});

afterEach(function () {
    deleteTestConfigFile();
});

test('back up a site', function (string $options, bool $database, bool $files, ?string $note) {
    $this->clientMock->shouldReceive('request')->once()->with('POST', 'sites/1/backups', [
        'json' => ['database' => $database, 'files' => $files, 'note' => $note],
    ])->andReturn(new Response(200, [], json_encode(['event_id' => 100])));

    $this->artisan("sites:backups:create 1 {$options}")
        ->expectsOutput('==> Backup queued.')
        ->assertExitCode(0);
})->with([
    'database and files by default' => ['', true, true, null],
    'only the database'             => ['--database', true, false, null],
    'only the files'                => ['--files', false, true, null],
    'both flags'                    => ['--database --files', true, true, null],
    'with a note'                   => ['--files --note="Before the plugin update"', false, true, 'Before the plugin update'],
]);

test('back up a site shows why the backup was rejected', function () {
    $this->clientMock->shouldReceive('request')->once()->with('POST', 'sites/1/backups', [
        'json' => ['database' => false, 'files' => true, 'note' => null],
    ])->andReturn(new Response(400, [], json_encode([
        'message' => 'Add a storage provider before backing up this site.',
    ])));

    $this->artisan('sites:backups:create 1 --files')
        ->expectsOutputToContain('Add a storage provider before backing up this site.')
        ->assertExitCode(1);
});
