"""Compatibility entry point: upgrade safely; seeding is now explicit."""
from migrate import main

if __name__ == '__main__':
    raise SystemExit(main())
