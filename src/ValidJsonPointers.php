<?php

declare(strict_types=1);

namespace JsonMachine;

use JsonMachine\Exception\InvalidArgumentException;

final class ValidJsonPointers
{
    /** @var string[] */
    private $jsonPointers = [];

    /** @var bool */
    private $validated = false;

    /**
     * @param string[] $jsonPointers
     */
    public function __construct(array $jsonPointers)
    {
        $this->jsonPointers = array_values($jsonPointers);
    }

    /**
     * @return string[]
     *
     * @throws InvalidArgumentException
     */
    public function toArray(): array
    {
        if ( ! $this->validated) {
            $this->validate();
        }

        return $this->jsonPointers;
    }

    /**
     * @return void
     *
     * @throws InvalidArgumentException
     */
    private function validate()
    {
        $this->validateFormat();
        $this->validateJsonPointersDoNotIntersect();
        $this->validated = true;
    }

    /**
     * @return void
     *
     * @throws InvalidArgumentException
     */
    private function validateFormat()
    {
        foreach ($this->jsonPointers as $jsonPointerEl) {
            if (preg_match('_^(/(([^/~])|(~[01]))*)*$_', $jsonPointerEl) === 0) {
                throw new InvalidArgumentException(
                    sprintf("Given value '%s' of \$jsonPointer is not valid JSON Pointer", $jsonPointerEl)
                );
            }
        }
    }

    /**
     * @return void
     *
     * @throws InvalidArgumentException
     */
    private function validateJsonPointersDoNotIntersect()
    {
        foreach ($this->jsonPointers as $keyA => $jsonPointerA) {
            foreach ($this->jsonPointers as $keyB => $jsonPointerB) {
                if ($keyA === $keyB) {
                    continue;
                }
                if (self::intersect($jsonPointerA, $jsonPointerB)) {
                    throw new InvalidArgumentException(
                        sprintf(
                            "JSON Pointers must not intersect. At least these two do: '%s', '%s'",
                            $jsonPointerA,
                            $jsonPointerB
                        )
                    );
                }
            }
        }
    }

    /**
     * Two JSON pointers intersect if some path matches both, or if one of them matches a parent of the other.
     */
    private static function intersect(string $jsonPointerA, string $jsonPointerB): bool
    {
        $tokensA = explode('/', $jsonPointerA);
        $tokensB = explode('/', $jsonPointerB);

        for ($i = min(count($tokensA), count($tokensB)) - 1; $i >= 0; --$i) {
            if ($tokensA[$i] !== $tokensB[$i]
                && ! ($tokensA[$i] === '-' && self::isArrayIndex($tokensB[$i]))
                && ! ($tokensB[$i] === '-' && self::isArrayIndex($tokensA[$i]))
            ) {
                return false;
            }
        }

        return true;
    }

    private static function isArrayIndex(string $referenceToken): bool
    {
        return preg_match('~^(?:0|[1-9]\d*)$~D', $referenceToken) === 1;
    }

    /**
     * @deprecated not used anymore
     */
    public static function wildcardify(string $jsonPointerPart): string
    {
        return preg_replace('~/\d+(/|$)~S', '/-$1', $jsonPointerPart);
    }

    /**
     * @deprecated
     * @see https://github.com/symfony/polyfill/blob/v1.24.0/src/Php80/Php80.php
     */
    public static function str_contains(string $haystack, string $needle): bool
    {
        trigger_error(__METHOD__.'() is deprecated.', E_USER_DEPRECATED);

        return '' === $needle || false !== strpos($haystack, $needle);
    }
}
