<?php

declare(strict_types=1);

namespace Intervention\Image\Laravel\Tests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Facade;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\DirectoryNotFoundException;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;
use Mockery;
use Intervention\Image\Laravel\Facades\Image as ImageFacade;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as TestBenchTestCase;
use ReflectionClass;

final class FacadeTest extends TestBenchTestCase
{
    use WithWorkbench;

    public function testImageFacadeIsASubclassOfFacade(): void
    {
        $facade = new ReflectionClass(Facade::class);
        $reflection = new ReflectionClass(ImageFacade::class);
        $this->assertTrue($reflection->isSubclassOf($facade));
    }

    public function testFacadeAccessorReturnsImage(): void
    {
        $reflection = new ReflectionClass(ImageFacade::class);
        $method = $reflection->getMethod('getFacadeAccessor');
        $method->setAccessible(true);
        $this->assertSame('intervention.image', $method->invoke(null));
    }

    public function testImageManagerUsesConfiguredOptions(): void
    {
        config([
            'intervention-image.driver' => Driver::class,
            'intervention-image.options.decodeAnimation' => false,
            'intervention-image.options.backgroundColor' => '000000',
            'intervention-image.options.strip' => true,
        ]);

        $manager = $this->app->make(ImageFacade::BINDING);
        $this->assertInstanceOf(ImageManager::class, $manager);
        $this->assertFalse($manager->driver->config()->decodeAnimation);
        $this->assertSame('000000', $manager->driver->config()->backgroundColor);
        $this->assertTrue($manager->driver->config()->strip);
    }

    public function testImageManagerUsesLegacyConfiguredOptions(): void
    {
        config([
            'image.driver' => Driver::class,
            'image.options.decodeAnimation' => false,
            'image.options.backgroundColor' => '000000',
            'image.options.strip' => true,
        ]);

        $manager = $this->app->make(ImageFacade::BINDING);
        $this->assertInstanceOf(ImageManager::class, $manager);
        $this->assertFalse($manager->driver->config()->decodeAnimation);
        $this->assertSame('000000', $manager->driver->config()->backgroundColor);
        $this->assertTrue($manager->driver->config()->strip);
    }

    public function testImageManagerDoesNotUseLegacyConfiguredOptions(): void
    {
        config([
            'image.driver' => 'value',
        ]);

        $manager = $this->app->make(ImageFacade::BINDING);
        $this->assertInstanceOf(ImageManager::class, $manager);
        $this->assertTrue($manager->driver->config()->decodeAnimation); // default
        $this->assertSame('ffffff', $manager->driver->config()->backgroundColor); // default
        $this->assertFalse($manager->driver->config()->strip); // default
    }

    public function testReadAnImage(): void
    {
        Storage::fake('images');
        $input = UploadedFile::fake()->image('image.jpg');
        $result = ImageFacade::decode($input);
        $this->assertInstanceOf(ImageInterface::class, $result);
    }

    public function testThrowsExceptionWhenReadingNonExistentImage(): void
    {
        $this->expectException(DirectoryNotFoundException::class);
        ImageFacade::decode('path/to/non_existent_image.jpg');
    }

    public function testCreateAnImage(): void
    {
        $this->assertInstanceOf(
            ImageInterface::class,
            ImageFacade::createImage(20, 10),
        );
    }

    public function testThrowsExceptionWhenCreatingImageWithInvalidDimensions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ImageFacade::createImage(-20, 10);
    }

    public function testAnimateAnImage(): void
    {
        $this->assertInstanceOf(
            ImageInterface::class,
            ImageFacade::createImage(30, 20, fn () => null),
        );
    }

    public function testFacadeCanBeFaked(): void
    {
        $image = Mockery::mock(ImageInterface::class);

        ImageFacade::shouldReceive('decode')
            ->once()
            ->with('image-content')
            ->andReturn($image);

        $this->assertSame($image, ImageFacade::decode('image-content'));
    }

    public function testAllBindingsResolveToTheSameInstance(): void
    {
        $manager = $this->app->make(ImageFacade::BINDING);

        $this->assertSame($manager, $this->app->make(ImageManager::class));
        $this->assertSame($manager, $this->app->make(ImageManagerInterface::class));
    }
}
