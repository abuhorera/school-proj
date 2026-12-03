<?php

return [

    /*
    | Cash the school keeps in its own chest, outside any bank account.
    |
    | There is no petty-cash ledger in this system, so there is nothing to read this from.
    | It used to be hard-coded as ₹45,000 and added into the "Total Cash & Bank" figure,
    | which overstated the school's cash position by that much on every page load. It now
    | defaults to zero: set it only if the school really does hold a float, and change it
    | here when the float changes.
    */
    'petty_cash' => (float) env('ACCOUNTS_PETTY_CASH', 0),

    /*
    | The window the dashboard's "annual" inflow, outflow and surplus cover when the
    | current academic session has no start and end date to use instead.
    */
    'annual_months' => (int) env('ACCOUNTS_ANNUAL_MONTHS', 12),

];
