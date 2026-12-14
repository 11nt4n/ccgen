class NoteStore:
    """In-memory note collection for a synthetic QA fixture."""
    def __init__(self):
        self._notes = []

    def add_note(self, text):
        if not isinstance(text, str) or not text.strip():
            raise ValueError("A nonempty note is required")
        self._notes.append(text)

    def list_notes(self):
        return list(self._notes)