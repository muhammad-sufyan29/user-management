import sys
import fitz  # PyMuPDF
import json
import re

def parse_pdf(file_path):
    doc = fitz.open(file_path)
    result = []

    for page in doc:
        text = page.get_text()
        room_match = re.search(r'CUI Attock CS Department Timetable.*?\n(.+?)\n', text)
        room_name = room_match.group(1).strip() if room_match else 'Unknown Room'

        # find timetable rows
        if "Monday" in text and "8:30" in text:
            lines = text.split('\n')
            for line in lines:
                if any(day in line for day in ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']):
                    continue
                if any(slot in line for slot in ['1', '2', '3', '4', '5']):
                    continue
                match = re.findall(r'(.*?)\s{2,}', line)
                if len(match) >= 5:
                    for i, val in enumerate(match):
                        result.append({
                            'room_name': room_name,
                            'day_of_week': ['Monday','Tuesday','Wednesday','Thursday','Friday'][i],
                            'slot_number': slot_num,
                            'class_name': val.strip(),
                            'subject': 'Unknown',
                            'teacher': 'Unknown'
                        })

    print(json.dumps(result))

if __name__ == '__main__':
    file_path = sys.argv[1]
    parse_pdf(file_path)
