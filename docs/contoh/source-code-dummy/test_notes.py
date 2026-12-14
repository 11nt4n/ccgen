import unittest
from notes import NoteStore

class NoteStoreTest(unittest.TestCase):
    def test_add_and_list(self):
        store = NoteStore()
        store.add_note("Synthetic note")
        self.assertEqual(["Synthetic note"], store.list_notes())

    def test_empty_note_is_rejected(self):
        with self.assertRaises(ValueError):
            NoteStore().add_note("")

if __name__ == "__main__":
    unittest.main()