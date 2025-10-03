<?php

namespace App\Constants;

class RegExpPattern
{

    /** @var string NUMBERS_WITH_DASHES constant
     * Pattern match: 1, 2-4, 3-2-1-4
     * Pattern don't match: 5, 1-5, 1-
     */
    const NUMBERS_WITH_DASHES = '/^[1-4](-[1-4](-[1-4](-[1-4])*)*)*$/siu';
    // Pattern::NUMBERS_WITH_DASHES

    /** @var string THREE_OR_FOUR_DIGITS_WITH_P constant
     * Pattern match: 123p, 4567p, 100p
     * Pattern don't match: 012p, 99p, 12345p, 123x
     */
    const THREE_OR_FOUR_DIGITS_WITH_P = '/^[1-9][0-9]{2,3}p$/s';
    // Pattern::THREE_OR_FOUR_DIGITS_WITH_P

    /** @var string POSITIVE_NUMBER constant
     * Pattern match: 1, 123, 456789, 9
     * Pattern don't match: 0123, abc, 123abc
     */
    const POSITIVE_NUMBER = '/^[1-9]+[0-9]*$/siu';
    // Pattern::POSITIVE_NUMBER

}