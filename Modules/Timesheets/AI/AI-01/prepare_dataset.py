"""Run the shared group-aware preparation tool for this task."""
import sys
from pathlib import Path

if __name__ == "__main__":
    folder = Path(__file__).resolve().parent
    sys.path.insert(0, str(folder.parent))
    from prepare import main

    main(folder)
