<?php

function printableDate($date, $format = 'full')
{
    if ($date) {
        $fmt = new \IntlDateFormatter('it_IT', NULL, NULL);

        switch($format) {
            case 'full':
                $fmt->setPattern('dd MMMM yyyy');
                break;

            case 'short':
                $fmt->setPattern('dd/MM/yyyy');
                break;
        }

        return ucwords($fmt->format(new DateTime($date)));
    }
    else {
        return '-';
    }
}

function canonicalDate($date)
{
    return (new DateTime($date))->format('Y-m-d');
}
