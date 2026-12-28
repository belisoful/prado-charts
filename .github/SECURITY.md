# Security policy

prado-charts draws charts from data that may have come from users. Output that can run or
load something, a file read or written at the browser's bidding, an object smuggled into
view state, a hang or memory exhaustion from one chart, or an error of a type the
documentation does not promise is a security bug, not an edge case.

## Reporting a vulnerability

Please report privately rather than in a public issue:

**<https://github.com/belisoful/prado-charts/security/advisories/new>**

That opens a private advisory only the maintainer can see. If you cannot use it, write to the
author instead: Brad Anderson <belisoful@icloud.com>.

A useful report says the version or commit you tested, your PHP and PRADO versions, what
happened, and the smallest template, data and code that show it.

The drawing itself is done by [php-charts](https://github.com/belisoful/php-charts). A flaw
in what a chart contains belongs there; a flaw in how this control binds data, keeps state
or writes the chart into a page belongs here. If you are not sure, report it to either.

## What to expect

This is a one-maintainer project. Reports are acknowledged as they are read and credited in
the changelog unless you would rather not be named. Please give a fix the chance to ship
before publishing details.

## Supported versions

The extension is pre-1.0. Fixes land in the next release; earlier releases are not patched.
