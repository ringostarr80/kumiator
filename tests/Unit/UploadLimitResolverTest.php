<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Upload\UploadLimitResolver;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Tests\TestCase;

final class UploadLimitResolverTest extends TestCase
{
    #[Test]
    public function applicationConfigWinsWhenItIsTheSmallestLimit(): void
    {
        // 1 KB liegt garantiert unter den PHP- und Livewire-Limits.
        config(['jetstream.profile_photo_max_kilobytes' => 1]);

        $limit = (new UploadLimitResolver())->resolveProfilePhotoLimit();

        $this->assertSame(1_024, $limit->bytes);
        $this->assertFalse($limit->constrainedByServer);
        $this->assertSame(1, $limit->kilobytes());
    }

    #[Test]
    public function livewireTemporaryUploadLimitWinsWhenItIsTheSmallest(): void
    {
        config(['jetstream.profile_photo_max_kilobytes' => 1_048_576]); // 1 GB
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:5']]);

        $limit = (new UploadLimitResolver())->resolveProfilePhotoLimit();

        $this->assertSame(5 * 1_024, $limit->bytes);
        $this->assertTrue($limit->constrainedByServer);
    }

    #[Test]
    public function phpIniLimitWinsWhenAppAndLivewireLimitsAreLarger(): void
    {
        config(['jetstream.profile_photo_max_kilobytes' => 1_048_576]); // 1 GB
        // Keine `max:`-Regel → Livewire-Schicht fällt aus der Minimum-Bildung.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file']]);

        $limit = (new UploadLimitResolver())->resolveProfilePhotoLimit();

        $this->assertSame((int) UploadedFile::getMaxFilesize(), $limit->bytes);
        $this->assertTrue($limit->constrainedByServer);
    }

    /**
     * Mit `max:0` lehnt Livewire jeden Upload ab. Das Formular soll dann kein Limit versprechen,
     * das nicht gilt.
     */
    #[Test]
    public function livewireLimitOfZeroIsPassedOn(): void
    {
        config(['jetstream.profile_photo_max_kilobytes' => 1_048_576]); // 1 GB
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:0']]);

        $limit = (new UploadLimitResolver())->resolveProfilePhotoLimit();

        $this->assertSame(0, $limit->bytes);
        $this->assertTrue($limit->constrainedByServer);
    }

    #[Test]
    public function livewireDefaultLimitAppliesWhenRulesAreNotConfigured(): void
    {
        config(['jetstream.profile_photo_max_kilobytes' => 1_048_576]); // 1 GB
        config(['livewire.temporary_file_upload.rules' => null]);

        $limit = (new UploadLimitResolver())->resolveProfilePhotoLimit();

        // Effektiv greift entweder das Livewire-Default (12 MB) oder das
        // kleinere PHP-Limit — in jedem Fall nicht das 1-GB-App-Limit.
        $this->assertTrue($limit->constrainedByServer);
        $this->assertLessThanOrEqual(12_288 * 1_024, $limit->bytes);
    }

    #[Test]
    public function acceptedExtensionsAreReturnedFromConfig(): void
    {
        config(['jetstream.profile_photo_accepted_extensions' => ['jpg', 'png', 'webp']]);

        $this->assertSame(
            ['jpg', 'png', 'webp'],
            (new UploadLimitResolver())->resolveProfilePhotoAcceptedExtensions(),
        );
    }

    #[Test]
    public function acceptedExtensionsAreNormalisedAndDeduplicated(): void
    {
        // Mischmasch aus Whitespace, führendem Punkt, Großschreibung, Duplikat
        // und Müll-Einträgen — alles soll defensiv bereinigt werden. Die Müll-
        // Einträge stehen vor gültigen: Die Bereinigung soll sie überspringen,
        // nicht an ihnen enden.
        config(['jetstream.profile_photo_accepted_extensions' => [
            42,
            '  .JPG ',
            '',
            'jpg',
            '.png',
            null,
            'WEBP',
        ]]);

        $this->assertSame(
            ['jpg', 'png', 'webp'],
            (new UploadLimitResolver())->resolveProfilePhotoAcceptedExtensions(),
        );
    }
}
