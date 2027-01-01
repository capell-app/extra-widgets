<?php

declare(strict_types=1);

use Capell\Admin\Filament\Resources\Pages\Pages\EditPage;
use Capell\Admin\Support\Widgets\WidgetDiscovery;
use Capell\Core\Enums\ContentStructure;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Page;
use Capell\ExtraWidgets\Tests\Support\ExtraWidgetProviders;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\WidgetYouTube\Filament\YouTubeWidget;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Workbench\App\Support\WidgetScreenshotFixtures;

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    CapellCore::forcePackageInstalled('capell-app/extra-widgets');
    ExtraWidgetProviders::register($this->app);
    Storage::set('public', Storage::fake('widget-picture-' . bin2hex(random_bytes(8))));
    config()->set('filament.default_filesystem_disk', 'public');
    Storage::disk('public')->put('widget-screenshots/workspace.jpg', UploadedFile::fake()->image('workspace.jpg')->getContent());
    Storage::disk('public')->put('widget-screenshots/workflow.jpg', UploadedFile::fake()->image('workflow.jpg')->getContent());
});

afterEach(function (): void {
    Storage::disk('public')->deleteDirectory('');
});

it('takes the same pictures in a widget as the media library does', function (string $name, bool $taken): void {
    test()->actingAsAdmin();
    resolve(WidgetDiscovery::class)->registerAuthoritative(YouTubeWidget::class);
    $page = Page::factory()->state(['content_structure_override' => ContentStructure::Blocks->value])
        ->withTranslations(data: ['content' => json_encode(WidgetScreenshotFixtures::blocks('youtube'), JSON_THROW_ON_ERROR)], contentStructure: ContentStructure::Blocks)
        ->create();

    $livewire = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
    $screen = $livewire->instance();
    assert($screen instanceof EditPage);
    $form = $screen->getSchema('form');
    assert($form instanceof Schema);
    $uploads = array_values(array_filter(
        $form->getFlatFields(withHidden: true),
        fn (Field $field): bool => $field instanceof FileUpload && str_contains((string) $field->getStatePath(), '.content.'),
    ));
    expect($uploads)->toHaveCount(1);
    $statePath = (string) $uploads[0]->getStatePath();
    $picture = $name === 'poster.png'
        ? UploadedFile::fake()->image($name, 40, 20)
        : UploadedFile::fake()->createWithContent($name, '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><foreignObject/><rect width="10" height="10"/></svg>');
    $before = Storage::disk('public')->allFiles();

    $livewire->set($statePath, [])
        ->set($statePath, [$picture])
        ->set(str_replace('.poster', '.videoId', $statePath), 'https://youtu.be/aqz-KE-bpKQ')
        ->call('save');

    $stored = array_filter(
        array_diff(Storage::disk('public')->allFiles(), $before),
        fn (string $path): bool => ! str_contains($path, 'livewire-tmp'),
    );

    expect($stored !== [])->toBe($taken);
})->with([
    'a photo' => ['poster.png', true],
    'a drawing the media library refuses' => ['poster.svg', false],
]);
