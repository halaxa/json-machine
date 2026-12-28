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
                if ($jsonPointerA === $jsonPointerB
                    || self::startsWith("$jsonPointerA/", "$jsonPointerB/")
                    || self::startsWith("$jsonPointerA/", self::wildcardify("$jsonPointerB/"))
                ) {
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

    public static function wildcardify(string $jsonPointerPart): string
    {
        return preg_replace('~/\d+(/|$)~S', '/-$1', $jsonPointerPart);
    }

    private static function startsWith(string $haystack, string $prefix): bool
    {
        return strncmp($haystack, $prefix, strlen($prefix)) === 0;
    }
}
