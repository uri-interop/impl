# Change Log

## 1.1.0

- Fix parsing of an empty host, a port of `0`, a password containing `:`, and
  a fragment containing a newline. The last `@` now ends the userinfo; a port
  too large for an int, or a failed regex match, throws.

- Keep a password of `''` or `0`, and a host of `0`, when composing.

- Keep the query string as given until `$queryParams` changes; compose it with
  `&` whatever `arg_separator.output` says; silence parse_str() warnings.

- Normalizing decodes a host before lowercasing it and a path before removing
  dot-segments, and no longer turns `%%411` into `%A1`.

- A relative-path reference keeps its dot-segments when normalized; adds
  `UriComponents::normalizePathKeepingDotSegments()`.

- Normalizing or resolving to a `//` path without an authority throws.

- ImmutableUri throws on a second constructor call; ImmutableUri and
  ReadonlyUri refuse dynamic properties.

- UriException extends RuntimeException.

## 1.0.0

Stable release.

## 1.0.0-beta4

Update to latest interfaces.

## 1.0.0-beta1

Ready for wide adoption.

## 1.0.0-alpha1

Ready for public review.
