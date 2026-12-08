<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\View;

use Nata\Form\Form;
use Nata\Form\FormRegistry;
use Nata\Routing\Router;
use Nata\View\Helper\Form as FormHelper;
use Nata\View\View;
use PHPUnit\Framework\TestCase;

/**
 * Sentinel for CONTORNO-NATAPHP-26: the Form view helper keeps the names of the
 * rendered elements for the whole page, so {Form->close} of a second form
 * skips a hidden field with a name already rendered by an earlier form (the
 * "Sair" form of the header took the _csrfToken of every non-AJAX form below
 * it). App\Form\App gives each form's CSRF field its own element name.
 *
 * When this test fails, the core is fixed: remove the workaround in
 * App\Form\App::_addCsrfField() (one element name, `_csrfToken`, again), this
 * test and the entry in CLAUDE.md.
 */
class FormHelperRenderedSentinelTest extends TestCase {

/**
 * Whether the test pushed a request onto the router stack.
 *
 * @var bool
 */
    protected bool $_pushedRequest = false;

/**
 * Gives the forms a request (a GET without data) when there is none.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        if (Router::getRequest() === null) {
            Router::setRequest([[], []]);
            $this->_pushedRequest = true;
        }
    }

/**
 * Removes the forms registered by the test.
 *
 * @return void
 */
    protected function tearDown(): void {
        FormRegistry::remove('SentinelFirst');
        FormRegistry::remove('SentinelSecond');
        if ($this->_pushedRequest) {
            Router::popRequest();
        }
        parent::tearDown();
    }

/**
 * The second form loses its hidden field (NATAPHP-26 still present).
 *
 * @return void
 */
    public function testSecondFormLosesHiddenFieldWithTheSameName(): void {
        FormRegistry::set('SentinelFirst', $this->_formWithHidden('sentinel-first'));
        FormRegistry::set('SentinelSecond', $this->_formWithHidden('sentinel-second'));

        $helper = new FormHelper(new View());
        $smarty = new class {
            public function assign($name, $value = null): void {
            }

            public function clearAssign($name): void {
            }
        };

        $first = $helper->open(['form' => 'SentinelFirst'], $smarty) . $helper->close([], $smarty);
        $second = $helper->open(['form' => 'SentinelSecond'], $smarty) . $helper->close([], $smarty);

        $this->assertStringContainsString('value="shared-value"', $first, 'The first form renders its hidden field.');
        $this->assertStringNotContainsString(
            'value="shared-value"',
            $second,
            'NATAPHP-26 is fixed: the second form renders its hidden field. Remove CONTORNO-NATAPHP-26 (App\Form\App::_addCsrfField()) and this test.'
        );
    }

/**
 * A plain form with one hidden field named `shared`.
 *
 * @param string $id Form id.
 * @return \Nata\Form\Form Form.
 */
    protected function _formWithHidden(string $id): Form {
        $form = new class extends Form {
            /**
             * Loads the hidden field.
             *
             * @return void
             */
            public function initialize() {
                $this->elements()->load([
                    'type' => 'hidden',
                    'name' => 'shared',
                    'value' => 'shared-value',
                ]);
            }
        };
        $form->id($id);
        return $form;
    }

}
