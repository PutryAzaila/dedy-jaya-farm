<?php

namespace Tests\Unit\Services\Qr;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Repositories\Contracts\QrScanRepository;
use App\Repositories\Contracts\QrTagRepository;
use App\Services\Qr\QrResolveService;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QrResolveServiceTest extends TestCase
{
    private MockInterface $tags;

    private MockInterface $scans;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->tags = Mockery::mock(QrTagRepository::class);
        $this->scans = Mockery::mock(QrScanRepository::class);
    }

    private function service(): QrResolveService
    {
        return new QrResolveService($this->tags, $this->scans);
    }

    private function tagHolding(?Animal $animal): QrTag
    {
        $tag = (new QrTag)->forceFill(['code' => 'Q001']);
        $tag->id = 7;

        $assignment = $animal === null ? null : (new QrTagAssignment)->setRelation('animal', $animal);

        return $tag->setRelation('openAssignment', $assignment);
    }

    private function animal(AnimalStatus $status, bool $published = true): Animal
    {
        $animal = (new Animal)->forceFill([
            'species' => Species::Cow, 'slug' => 'sapi-1', 'status' => $status, 'is_published' => $published,
        ]);
        $animal->id = 3;

        return $animal;
    }

    public function test_unknown_code_resolves_to_null_and_logs_nothing(): void
    {
        $this->tags->shouldReceive('findByCode')->with('NOPE')->andReturn(null);
        $this->scans->shouldNotReceive('record');

        $this->assertNull($this->service()->resolve('NOPE', 'visitor', 'Mozilla/5.0'));
    }

    public function test_tag_without_an_animal_does_not_redirect_but_the_scan_is_logged(): void
    {
        $this->tags->shouldReceive('findByCode')->andReturn($this->tagHolding(null));
        $this->scans->shouldReceive('record')->once()->withArgs(fn (int $tag, ?int $animal): bool => $tag === 7 && $animal === null);

        $resolution = $this->service()->resolve('Q001', 'visitor', 'Mozilla/5.0');

        $this->assertFalse($resolution->shouldRedirect());
        $this->assertNull($resolution->animal);
    }

    /**
     * @return array<string, array{AnimalStatus, bool, bool}>
     */
    public static function visibility(): array
    {
        return [
            'available published redirects' => [AnimalStatus::Available, true, true],
            'booked published redirects' => [AnimalStatus::Booked, true, true],
            'sold published redirects to the archive page' => [AnimalStatus::Sold, true, true],
            'archived does not redirect' => [AnimalStatus::Archived, true, false],
            'unpublished does not redirect' => [AnimalStatus::Available, false, false],
        ];
    }

    #[DataProvider('visibility')]
    public function test_redirect_only_for_publicly_visible_animals(AnimalStatus $status, bool $published, bool $redirects): void
    {
        $animal = $this->animal($status, $published);
        $this->tags->shouldReceive('findByCode')->andReturn($this->tagHolding($animal));
        $this->scans->shouldReceive('record')->once()->withArgs(fn (int $tag, ?int $animalId): bool => $animalId === ($redirects ? 3 : null));

        $resolution = $this->service()->resolve('Q001', 'visitor', 'Mozilla/5.0');

        $this->assertSame($redirects, $resolution->shouldRedirect());
        $this->assertSame($redirects ? $animal->public_url.'?via=qr' : null, $resolution->redirectUrl);
    }

    public function test_trashed_animal_does_not_redirect(): void
    {
        $animal = $this->animal(AnimalStatus::Available);
        $animal->deleted_at = now();
        $this->tags->shouldReceive('findByCode')->andReturn($this->tagHolding($animal));
        $this->scans->shouldReceive('record')->once();

        $this->assertFalse($this->service()->resolve('Q001', 'visitor', 'Mozilla/5.0')->shouldRedirect());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function botAgents(): array
    {
        return [
            'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1)'],
            'whatsapp preview' => ['WhatsApp/2.23.1 A'],
            'facebook preview' => ['facebookexternalhit/1.1'],
            'curl' => ['curl/8.0'],
        ];
    }

    #[DataProvider('botAgents')]
    public function test_bots_and_link_previews_are_not_counted(string $userAgent): void
    {
        $this->tags->shouldReceive('findByCode')->andReturn($this->tagHolding(null));
        $this->scans->shouldNotReceive('record');

        $this->assertNotNull($this->service()->resolve('Q001', 'visitor', $userAgent));
    }

    public function test_same_visitor_is_counted_once_within_the_dedupe_window_but_a_new_visitor_is_counted(): void
    {
        $this->tags->shouldReceive('findByCode')->andReturn($this->tagHolding(null));
        $this->scans->shouldReceive('record')->twice();

        $service = $this->service();
        $service->resolve('Q001', 'visitor-a', 'Mozilla/5.0');
        $service->resolve('Q001', 'visitor-a', 'Mozilla/5.0');
        $service->resolve('Q001', 'visitor-b', 'Mozilla/5.0');

        $this->assertSame(600, QrResolveService::DEDUPE_SECONDS);
    }
}
