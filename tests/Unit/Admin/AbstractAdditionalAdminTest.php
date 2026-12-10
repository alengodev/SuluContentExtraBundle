<?php

declare(strict_types=1);

namespace Alengo\SuluContentExtraBundle\Tests\Unit\Admin;

use Alengo\SuluContentExtraBundle\Admin\AbstractAdditionalAdmin;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\View\DropdownToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Application\RequestWorkflow\RequestWorkflowResolverInterface;
use Sulu\Content\Infrastructure\Sulu\Admin\ContentViewBuilderFactoryInterface;
use Sulu\Page\Domain\Model\PageInterface;

final class AbstractAdditionalAdminTest extends TestCase
{
    public function testTakesTheReviewToolbarFromTheContentViewBuilderFactory(): void
    {
        $this->requireReviewWorkflows();

        $save = new DropdownToolbarAction('sulu_admin.save', 'su-save', []);
        $approval = new ToolbarAction('sulu_content.review_workflow_transition_request');

        $factory = $this->createMock(ContentViewBuilderFactoryInterface::class);
        $factory->expects(self::once())
            ->method('getWorkflowTransitionRequestToolbarActions')
            ->with(PageInterface::class, 'save-condition', 'publish-condition', 'review-condition')
            ->willReturn(['save' => $save, 'approval' => $approval]);

        $toolbarActions = TestAdditionalAdmin::toolbarActions(
            $factory,
            PageInterface::class,
            'save-condition',
            'publish-condition',
            'review-condition',
        );

        self::assertCount(3, $toolbarActions);
        self::assertSame($save, $toolbarActions[0]);
        self::assertSame($approval, $toolbarActions[1]);
        self::assertInstanceOf(DropdownToolbarAction::class, $toolbarActions[2]);
        self::assertSame('sulu_admin.edit', $toolbarActions[2]->getOptions()['label'] ?? null);
    }

    public function testOmittedConditionsKeepTheFactoryDefaults(): void
    {
        $this->requireReviewWorkflows();

        $factory = $this->createMock(ContentViewBuilderFactoryInterface::class);
        $factory->expects(self::once())
            ->method('getWorkflowTransitionRequestToolbarActions')
            ->with(PageInterface::class)
            ->willReturn([
                'save' => new DropdownToolbarAction('sulu_admin.save', 'su-save', []),
                'approval' => new ToolbarAction('sulu_content.review_workflow_transition_request'),
            ]);

        TestAdditionalAdmin::toolbarActions($factory, PageInterface::class);
    }

    public function testFallsBackToThePlainToolbarWithoutReviewWorkflows(): void
    {
        if (\interface_exists(RequestWorkflowResolverInterface::class)) {
            self::markTestSkipped('Sulu 3.0.x only.');
        }

        $toolbarActions = TestAdditionalAdmin::toolbarActions(
            $this->createStub(ContentViewBuilderFactoryInterface::class),
            PageInterface::class,
        );

        self::assertCount(2, $toolbarActions);
        self::assertInstanceOf(DropdownToolbarAction::class, $toolbarActions[0]);
        self::assertSame('sulu_admin.save', $toolbarActions[0]->getOptions()['label'] ?? null);
    }

    public function testWithoutLiveKeepsTheKeyedCoreEntriesThatDoNotPublish(): void
    {
        $saveDraft = new ToolbarAction('sulu_admin.save', ['label' => 'sulu_admin.save_draft', 'options' => ['action' => 'draft']]);
        $requestForPublish = new ToolbarAction('sulu_content.request_for_publish');
        $provided = new ToolbarAction('app.schedule');

        $filtered = TestAdditionalAdmin::filter([
            new DropdownToolbarAction('sulu_admin.save', 'su-save', [
                'save_draft' => $saveDraft,
                'request_for_publish' => $requestForPublish,
                'publish' => new ToolbarAction('sulu_admin.publish'),
                'bypass_review_publish' => new ToolbarAction('sulu_admin.publish', [
                    'label' => 'sulu_content.workflow_transition_request.bypass_review_publish',
                ]),
                0 => $provided,
            ]),
        ], $this->securityChecker(edit: true, live: false));

        self::assertCount(1, $filtered);
        self::assertSame(
            ['save_draft' => $saveDraft, 'request_for_publish' => $requestForPublish, 0 => $provided],
            $filtered[0]->getOptions()['toolbarActions'] ?? null,
        );
    }

    public function testWithoutLiveKeepsAListOfEntriesAList(): void
    {
        $saveDraft = new ToolbarAction('sulu_admin.save', ['label' => 'sulu_admin.save_draft', 'options' => ['action' => 'draft']]);
        $requestForPublish = new ToolbarAction('sulu_content.request_for_publish');

        $filtered = TestAdditionalAdmin::filter([
            new DropdownToolbarAction('sulu_admin.save', 'su-save', [
                $saveDraft,
                new ToolbarAction('sulu_admin.save', ['label' => 'sulu_admin.save_publish', 'options' => ['action' => 'publish']]),
                $requestForPublish,
                new ToolbarAction('sulu_admin.publish'),
            ]),
        ], $this->securityChecker(edit: true, live: false));

        self::assertSame([$saveDraft, $requestForPublish], $filtered[0]->getOptions()['toolbarActions'] ?? null);
    }

    public function testWithLiveKeepsTheSaveDropdown(): void
    {
        $save = new DropdownToolbarAction('sulu_admin.save', 'su-save', ['publish' => new ToolbarAction('sulu_admin.publish')]);

        $filtered = TestAdditionalAdmin::filter([$save], $this->securityChecker(edit: true, live: true));

        self::assertSame([$save], $filtered);
    }

    public function testWithoutEditDropsTheSaveDropdownAndWithoutLiveTheEditDropdown(): void
    {
        $approval = new ToolbarAction('sulu_content.review_workflow_transition_request');

        $filtered = TestAdditionalAdmin::filter([
            new DropdownToolbarAction('sulu_admin.save', 'su-save', []),
            $approval,
            new DropdownToolbarAction('sulu_admin.edit', 'su-pen', []),
        ], $this->securityChecker(edit: false, live: false));

        self::assertSame([$approval], $filtered);
    }

    private function securityChecker(bool $edit, bool $live): SecurityCheckerInterface
    {
        $securityChecker = $this->createStub(SecurityCheckerInterface::class);
        $securityChecker->method('hasPermission')->willReturnMap([
            ['sulu.global.articles', PermissionTypes::EDIT, $edit],
            ['sulu.global.articles', PermissionTypes::LIVE, $live],
        ]);

        return $securityChecker;
    }

    private function requireReviewWorkflows(): void
    {
        if (!\interface_exists(RequestWorkflowResolverInterface::class)) {
            self::markTestSkipped('Review workflows need Sulu 3.1.');
        }
    }
}

/**
 * @internal exposes the protected toolbar factory method to the test
 */
final class TestAdditionalAdmin extends AbstractAdditionalAdmin
{
    /**
     * @param class-string<PageInterface> $contentRichEntityClass
     *
     * @return list<ToolbarAction>
     */
    public static function toolbarActions(
        ContentViewBuilderFactoryInterface $factory,
        string $contentRichEntityClass,
        ?string $saveVisibleCondition = null,
        ?string $publishVisibleCondition = null,
        ?string $reviewVisibleCondition = null,
    ): array {
        return self::createToolbarActions(
            $factory,
            $contentRichEntityClass,
            $saveVisibleCondition,
            $publishVisibleCondition,
            $reviewVisibleCondition,
        );
    }

    /**
     * @param list<ToolbarAction> $toolbarActions
     *
     * @return list<ToolbarAction>
     */
    public static function filter(array $toolbarActions, SecurityCheckerInterface $securityChecker): array
    {
        return self::filterToolbarActionsByContextPermission($toolbarActions, $securityChecker, 'sulu.global.articles');
    }
}
