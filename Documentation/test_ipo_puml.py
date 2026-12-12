# -*- coding: utf-8 -*-
import plantuml

server = plantuml.PlantUML(url='http://www.plantuml.com/plantuml/img/')

puml = """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 12
skinparam dpi 200
skinparam shadowing false
skinparam linetype ortho
skinparam roundcorner 0

rectangle "INPUT" as in_box #FFFFFF {
  label "• User Information\\n• Resident Information\\n• Household Information\\n• Zone and Sitio Assignments\\n• Visit Schedules\\n• Location Coordinates (GPS)\\n• Patient Vital Signs\\n• Maternal and Child Data" as in_t
}

rectangle "PROCESS" as pr_box #FFFFFF {
  label "• Manage user accounts\\n• Manage household records\\n• Manage resident profiling\\n• Assign BHW to zone / sitio\\n• Schedule home visits\\n• Record visit logs with GPS\\n• Process maternal & vaccine forms\\n• Generate health reports" as pr_t
}

rectangle "OUTPUT" as out_box #FFFFFF {
  label "\\n\\n\\n**BARANGAY HEALTH WORKER**\\n**MANAGEMENT SYSTEM**\\n**(BHWMS)**\\n\\n\\n" as out_t
}

rectangle "SYSTEM EVALUATION\\n(ISO/IEC 25010)" as eval_box #FFFFFF

in_box -right-> pr_box
pr_box -right-> out_box
out_box -down-> eval_box
eval_box -left-> in_box : Feedback

@enduml
"""

try:
    png_data = server.processes(puml.strip())
    with open('Documentation/figures/test_ipo_puml.png', 'wb') as f:
        f.write(png_data)
    print("PlantUML generated test_ipo_puml.png, bytes:", len(png_data))
except Exception as e:
    print("PlantUML error:", e)

