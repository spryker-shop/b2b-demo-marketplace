<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace PyzTest\Yves\ApplicationAdvisor\Mapper;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ApplicationAdvisorStructuredTransfer;
use Generated\Shared\Transfer\GripperSizingRequestTransfer;
use Pyz\Service\GripperSizing\GripperSizingConfig;
use Pyz\Yves\ApplicationAdvisor\ApplicationAdvisorConfig;
use Pyz\Yves\ApplicationAdvisor\Mapper\GripperSizingRequestMapper;

/**
 * Auto-generated group annotations
 *
 * @group PyzTest
 * @group Yves
 * @group ApplicationAdvisor
 * @group Mapper
 * @group GripperSizingRequestMapperTest
 * Add your own group annotations below this line
 */
class GripperSizingRequestMapperTest extends Unit
{
    public function testMapKeepsValidValuesFromTheAiResult(): void
    {
        // Arrange
        $applicationAdvisorStructuredTransfer = (new ApplicationAdvisorStructuredTransfer())
            ->setWorkpieceMassKg(18.0)
            ->setLoadCase(GripperSizingConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE)
            ->setSurface(GripperSizingConfig::SURFACE_OILY)
            ->setAccelerationMs2(10.0)
            ->setNumberOfCups(6)
            ->setIsFoodContact(true);

        // Act
        $gripperSizingRequestTransfer = $this->createMapper()->mapApplicationAdvisorStructuredToGripperSizingRequest(
            $applicationAdvisorStructuredTransfer,
            new GripperSizingRequestTransfer(),
        );

        // Assert
        $this->assertSame(18.0, $gripperSizingRequestTransfer->getMassKg());
        $this->assertSame(GripperSizingConfig::LOAD_CASE_HORIZONTAL_HORIZONTAL_MOVE, $gripperSizingRequestTransfer->getLoadCase());
        $this->assertSame(GripperSizingConfig::SURFACE_OILY, $gripperSizingRequestTransfer->getSurface());
        $this->assertSame(10.0, $gripperSizingRequestTransfer->getAcceleration());
        $this->assertSame(6, $gripperSizingRequestTransfer->getNumberOfCups());
        $this->assertTrue($gripperSizingRequestTransfer->getIsFoodContact());
    }

    public function testMapFallsBackToDefaultsForUnknownOrInvalidValues(): void
    {
        // Arrange
        $config = new ApplicationAdvisorConfig();
        $applicationAdvisorStructuredTransfer = (new ApplicationAdvisorStructuredTransfer())
            ->setWorkpieceMassKg(500.0)
            ->setLoadCase('upside-down')
            ->setSurface('')
            ->setAccelerationMs2(0.0)
            ->setNumberOfCups(3)
            ->setIsFoodContact(false);

        // Act
        $gripperSizingRequestTransfer = $this->createMapper()->mapApplicationAdvisorStructuredToGripperSizingRequest(
            $applicationAdvisorStructuredTransfer,
            new GripperSizingRequestTransfer(),
        );

        // Assert
        $this->assertSame($config->getMaxMassKg(), $gripperSizingRequestTransfer->getMassKg());
        $this->assertSame($config->getDefaultLoadCase(), $gripperSizingRequestTransfer->getLoadCase());
        $this->assertSame($config->getDefaultSurface(), $gripperSizingRequestTransfer->getSurface());
        $this->assertSame($config->getDefaultAcceleration(), $gripperSizingRequestTransfer->getAcceleration());
        $this->assertSame($config->getDefaultNumberOfCups(), $gripperSizingRequestTransfer->getNumberOfCups());
        $this->assertSame($config->getDefaultSafetyFactor(), $gripperSizingRequestTransfer->getSafetyFactor());
    }

    public function testHasEnoughDataRequiresAMass(): void
    {
        // Arrange
        $mapper = $this->createMapper();

        // Act & Assert
        $this->assertFalse($mapper->hasEnoughData((new ApplicationAdvisorStructuredTransfer())->setWorkpieceMassKg(0.0)));
        $this->assertTrue($mapper->hasEnoughData((new ApplicationAdvisorStructuredTransfer())->setWorkpieceMassKg(2.0)));
    }

    private function createMapper(): GripperSizingRequestMapper
    {
        return new GripperSizingRequestMapper(new ApplicationAdvisorConfig());
    }
}
