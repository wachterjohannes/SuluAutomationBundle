<?php

/*
 * This file is part of Sulu.
 *
 * (c) Sulu GmbH
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Sulu\Bundle\AutomationBundle\RequestForPublishing;

use Sulu\Content\Application\WorkflowTransitionRequest\Event\WorkflowTransitionRequestFinalizingEvent;
use Sulu\Content\Domain\Exception\InvalidWorkflowTransitionRequestDataException;

/**
 * Refuses a request that switches "Publish automatically" on without a date or with a date that has passed,
 * because nothing would be scheduled and the requester would not learn it.
 * The core dispatches the event before it stores the data, so a refused request stays created and the requester
 * can correct the form.
 */
final class PublishAtRequestDataValidator
{
    public function __construct(private readonly ?\DateTimeImmutable $now = null)
    {
    }

    public function __invoke(WorkflowTransitionRequestFinalizingEvent $event): void
    {
        $data = $event->getData();
        if (true !== ($data[PublishAtAction::TOGGLE_KEY] ?? null)) {
            return;
        }

        $publishAt = PublishAtAction::readPublishAt($data);
        if (null === $publishAt) {
            throw new InvalidWorkflowTransitionRequestDataException([['key' => 'sulu_automation.publish_at_required', 'parameters' => []]]);
        }

        if ($publishAt <= ($this->now ?? new \DateTimeImmutable())) {
            throw new InvalidWorkflowTransitionRequestDataException([['key' => 'sulu_automation.publish_at_in_past', 'parameters' => []]]);
        }
    }
}
