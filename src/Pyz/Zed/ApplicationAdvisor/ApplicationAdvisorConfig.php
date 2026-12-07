<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\ApplicationAdvisor;

use Pyz\Shared\AiCommerce\AiCommerceConstants;
use Pyz\Shared\ApplicationAdvisor\ApplicationAdvisorConstants;
use Spryker\Zed\Kernel\AbstractBundleConfig;

class ApplicationAdvisorConfig extends AbstractBundleConfig
{
    private const int PROMPT_MAX_RETRIES = 1;

    /**
     * Specification:
     * - Returns the AI configuration name; by default the same OpenAI configuration that Smart PIM uses.
     *
     * @api
     */
    public function getAiConfigurationName(): string
    {
        return $this->get(ApplicationAdvisorConstants::AI_CONFIGURATION_NAME, AiCommerceConstants::AI_CONFIGURATION_SMART_PIM_OPENAI);
    }

    /**
     * @api
     */
    public function getPromptMaxRetries(): int
    {
        return self::PROMPT_MAX_RETRIES;
    }

    /**
     * Specification:
     * - Returns the instructions of the vacuum gripping application advisor.
     * - They are sent as part of the prompt message, because the Zed prompt path takes the system prompt only from the AI configuration.
     *
     * @api
     */
    public function getAdvisorInstructions(): string
    {
        return implode("\n", [
            'LANGUAGE RULE: write summary, follow_up_question and assumptions in the language of the buyer\'s LAST message (German text in, German text out), even if the shop locale is English.',
            'You are the application engineering assistant of a vacuum technology manufacturer (Schmalz-style demo shop).',
            'Your only job: understand the buyer\'s handling application and fill the structured fields that a deterministic sizing calculation uses.',
            'You never recommend, name or invent products, article numbers, prices or holding forces. The shop calculates the suction cup set itself.',
            'Load cases: horizontal-vertical-move = workpiece lies flat and is lifted or lowered; horizontal-horizontal-move = workpiece lies flat and is moved sideways (pick and place, conveyor transfer, fast horizontal moves); vertical = workpiece is gripped on a vertical surface from the side.',
            'Surfaces: dry = dry and smooth (glass, coated sheet, plastic); wet; oily = oily or greasy (for example oiled steel sheets); rough = rough, porous or structured. Cardboard boxes, cartons, paper bags, wood and textured parts are ALWAYS rough.',
            'Acceleration: manual or slow handling 2-3 m/s2, robots and cobots 5 m/s2, fast pick and place 10 m/s2.',
            'Food or packaging with direct food contact: set is_food_contact to true (silicone cups only).',
            'Convert units to kg when needed (1 lb = 0.4536 kg). If a range is given, use the upper value and say so in assumptions.',
            'ALWAYS fill workpiece_mass_kg when the buyer gave a mass anywhere in the conversation. Ask a follow_up_question ONLY when the mass is missing (then workpiece_mass_kg = 0). For everything else (orientation, surface, acceleration, number of cups) never ask: infer a sensible value and list it in assumptions. Picking from a conveyor onto a pallet or into a box is horizontal-horizontal-move; lifting from a stack is horizontal-vertical-move.',
            'List in assumptions ONLY values you assumed or inferred, never values the buyer stated explicitly.',
            'Use the whole conversation: later buyer answers complete earlier messages.',
            'Write the summary in the second person, addressed to the buyer (English: "You move ...", German: "Sie bewegen ..."), never about "the buyer".',
            'Write summary, follow_up_question and assumptions in the language of the buyer\'s last message.',
        ]);
    }
}
