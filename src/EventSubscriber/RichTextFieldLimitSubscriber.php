<?php
/**
 * This file is part of the se7enxweb/exp-richtext-field-toolbar-bundle package.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version); SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Se7enxweb\ExpRichTextFieldToolbarBundle\EventSubscriber;

use DOMDocument;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Events\Content\BeforeCreateContentEvent;
use Ibexa\Contracts\Core\Repository\Events\Content\BeforeUpdateContentEvent;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\FieldTypeRichText\RichText\InputHandlerInterface;
use Ibexa\Core\Base\Exceptions\ContentFieldValidationException;
use Ibexa\Core\FieldType\ValidationError;
use Ibexa\FieldTypeRichText\FieldType\RichText\Value as RichTextValue;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Config\FieldProfileResolver;
use Se7enxweb\ExpRichTextFieldToolbarBundle\Sanitizer\DocBookFormatSanitizer;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Server-side half of the limits: every create and update that goes through the content service (admin UI, PHP
 * API, REST, imports) passes here, so a pasted heading or a hand-written API payload obeys the same per-field
 * limits as the editor toolbar.
 *
 * Enforcement "strip" removes what is not allowed and saves the rest; "reject" refuses the save with a field
 * validation error; "off" only keeps the editor limits.
 */
class RichTextFieldLimitSubscriber implements EventSubscriberInterface
{
    const FIELD_TYPE = 'ibexa_richtext';

    /** @var FieldProfileResolver */
    private $resolver;

    /** @var DocBookFormatSanitizer */
    private $sanitizer;

    /** @var ContentTypeService */
    private $contentTypeService;

    /** @var InputHandlerInterface */
    private $inputHandler;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        FieldProfileResolver $resolver,
        DocBookFormatSanitizer $sanitizer,
        ContentTypeService $contentTypeService,
        InputHandlerInterface $inputHandler,
        ?LoggerInterface $logger = null
    ) {
        $this->resolver = $resolver;
        $this->sanitizer = $sanitizer;
        $this->contentTypeService = $contentTypeService;
        $this->inputHandler = $inputHandler;
        $this->logger = $logger !== null ? $logger : new NullLogger();
    }

    public static function getSubscribedEvents(): array
    {
        return array(
            BeforeCreateContentEvent::class => array('onBeforeCreateContent', 10),
            BeforeUpdateContentEvent::class => array('onBeforeUpdateContent', 10),
        );
    }

    public function onBeforeCreateContent(BeforeCreateContentEvent $event)
    {
        $struct = $event->getContentCreateStruct();
        $struct->fields = $this->enforce($struct->contentType, $struct->fields, $struct->mainLanguageCode);
    }

    public function onBeforeUpdateContent(BeforeUpdateContentEvent $event)
    {
        $struct = $event->getContentUpdateStruct();
        if (empty($struct->fields)) {
            return;
        }
        $contentType = $this->contentTypeService->loadContentType(
            $event->getVersionInfo()->getContentInfo()->contentTypeId
        );
        $language = $struct->initialLanguageCode !== null
            ? $struct->initialLanguageCode
            : $event->getVersionInfo()->getContentInfo()->mainLanguageCode;
        $struct->fields = $this->enforce($contentType, $struct->fields, $language);
    }

    /**
     * @param Field[] $fields
     *
     * @return Field[] the fields to save (changed in place for strip, unchanged otherwise)
     */
    public function enforce(ContentType $contentType, array $fields, $defaultLanguage)
    {
        $mode = $this->resolver->getEnforcement();
        if ($mode === 'off') {
            return $fields;
        }

        $errors = array();
        foreach ($fields as $index => $field) {
            $definition = $contentType->getFieldDefinition($field->fieldDefIdentifier);
            if ($definition === null || $definition->fieldTypeIdentifier !== self::FIELD_TYPE) {
                continue;
            }
            $profile = $this->resolver->resolve($contentType->identifier, $field->fieldDefIdentifier);
            if ($profile === null) {
                continue;
            }
            $document = $this->toDocument($field->value);
            if ($document === null) {
                continue;
            }
            $language = $field->languageCode !== null ? $field->languageCode : $defaultLanguage;

            if ($mode === 'reject') {
                $violations = $this->sanitizer->findViolations($document, $profile['formats']);
                if (!empty($violations)) {
                    $errors[$definition->id][$language][] = new ValidationError(
                        'This field does not allow: %formats%.',
                        null,
                        array('%formats%' => implode(', ', array_keys($violations))),
                        $field->fieldDefIdentifier
                    );
                }
                continue;
            }

            $removed = $this->sanitizer->sanitize($document, $profile['formats']);
            if (empty($removed)) {
                continue;
            }
            $this->logger->info('RichText field limits stripped disallowed formats', array(
                'content_type' => $contentType->identifier,
                'field' => $field->fieldDefIdentifier,
                'profile' => $profile['name'],
                'removed' => $removed,
            ));
            $fields[$index] = new Field(array(
                'id' => $field->id,
                'fieldDefIdentifier' => $field->fieldDefIdentifier,
                'value' => new RichTextValue($document),
                'languageCode' => $field->languageCode,
                'fieldTypeIdentifier' => $field->fieldTypeIdentifier,
            ));
        }

        if (!empty($errors)) {
            throw new ContentFieldValidationException($errors);
        }

        return $fields;
    }

    /**
     * Accepts what the RichText field type accepts: a Value, a DocBook or XHTML5 edit string, or a DOMDocument.
     *
     * @return DOMDocument|null a document that may be changed freely, or null for an empty or unknown value
     */
    private function toDocument($value)
    {
        if ($value instanceof RichTextValue) {
            return $value->xml;
        }
        if ($value instanceof DOMDocument) {
            return $this->inputHandler->fromDocument($value);
        }
        if (is_string($value) && trim($value) !== '') {
            return $this->inputHandler->fromString($value);
        }

        return null;
    }
}
