# -*- coding: utf-8 -*-
import os
import plantuml

os.makedirs('Documentation/figures', exist_ok=True)
server = plantuml.PlantUML(url='http://www.plantuml.com/plantuml/img/')

diagrams = {
    'figure1_ipo.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam dpi 200
skinparam shadowing false

package "INPUT" as in_pkg #F5F5F5 {
  [• User Information\\n• Resident Information\\n• Household Information\\n• Zone & Sitio Assignments (Zones 1-7)\\n• Visit Schedules\\n• Location Coordinates (GPS)\\n• Patient Vital Signs\\n• Maternal & Child Health Data] as in_box
}

package "PROCESS" as pr_pkg #F5F5F5 {
  [• Manage user accounts\\n• Manage household records\\n• Manage resident profiling\\n• Assign BHW to zone / sitio\\n• Schedule home visits\\n• Record visit logs with GPS\\n• Process maternal & child forms\\n• Generate health reports\\n• Evaluate system (ISO 25010)] as pr_box
}

package "OUTPUT" as out_pkg #F5F5F5 {
  [BARANGAY HEALTH WORKER\\nMANAGEMENT SYSTEM (BHWMS)\\n\\n• Centralized Health Database\\n• Location Verification Map\\n• Digitized Health Records\\n• Printable Summary Reports\\n\\nSYSTEM'S EVALUATION] as out_box
}

in_box -> pr_box
pr_box -> out_box
out_box ..> in_box : Evaluation Feedback Loop
out_box ..> pr_box
@enduml
""",

    'figure2_sdlc.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam dpi 200
skinparam shadowing false

package "Prototyping Model Phases" #F9F9F9 {
  [1. Requirements Gathering] as p1
  [2. Quick Design] as p2
  [3. Prototype Development] as p3
  [4. User Evaluation] as p4
  [5. Refinement] as p5
  [6. Testing] as p6
  [7. Deployment] as p7
}

p1 -> p2
p2 -> p3
p3 -> p4
p4 -> p5 : User Feedback
p5 -> p3 : Iteration / Revisions
p5 -> p6 : If Prototype is Approved
p6 -> p7
@enduml
""",

    'figure3_usecase.png': """
@startuml
left to right direction
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam dpi 200
skinparam shadowing false

actor "Punong Barangay\\n(Administrator)" as Admin
actor "Health Supervisor" as Sup
actor "Barangay Health\\nWorker (BHW)" as BHW

rectangle "Barangay Health Worker Management System (BHWMS)" {
  usecase "Log in to System" as UC_Login
  usecase "Manage User Accounts" as UC_Users
  usecase "Configure Barangay Settings" as UC_Settings
  usecase "Manage Household Records" as UC_Households
  usecase "Manage Resident Profiles" as UC_Residents
  usecase "Assign BHW to Zone / Sitio" as UC_Assign
  usecase "Schedule Home Visits" as UC_Schedule
  usecase "Record Visit Logs with GPS" as UC_LogVisit
  usecase "View Location Map" as UC_Map
  usecase "View Maternal & Vaccine Forms" as UC_Forms
  usecase "Generate & Print Reports" as UC_Reports
  usecase "Evaluate System (ISO 25010)" as UC_ISO
}

Admin --> UC_Login
Admin --> UC_Users
Admin --> UC_Settings
Admin --> UC_Assign
Admin --> UC_Map
Admin --> UC_Reports
Admin --> UC_ISO

Sup --> UC_Login
Sup --> UC_Schedule
Sup --> UC_Map
Sup --> UC_Forms
Sup --> UC_Reports
Sup --> UC_ISO

BHW --> UC_Login
BHW --> UC_Households
BHW --> UC_Residents
BHW --> UC_Schedule
BHW --> UC_LogVisit
BHW --> UC_Forms
@enduml
""",

    'figure4_activity.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam dpi 200
skinparam shadowing false

start
:BHW logs in to the system;
:Opens assigned visit schedule;
:Arrives at resident household;
:Opens visit log form;
:System captures GPS location (Latitude & Longitude);
:BHW inputs vital signs (BP, Temp, Pulse) and remarks;
:BHW submits visit log;
:System validates coordinates using Haversine formula;
if (Coordinates valid and within barangay?) then (Yes)
  :Save visit log to database;
  :Update visit schedule status to 'Completed';
  :Plot visit marker on barangay map;
  :Display success confirmation;
else (No)
  :Display warning and flag for supervisor review;
endif
stop
@enduml
""",

    'figure5_class.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 13
skinparam dpi 200
skinparam classAttributeIconSize 0
skinparam shadowing false

class User {
  +id : int
  +name : string
  +email : string
  +role : string
  +password : string
}

class Household {
  +id : int
  +household_no : string
  +zone_sitio : string
  +head_name : string
  +water_source : string
  +toilet_type : string
}

class Resident {
  +id : int
  +household_id : int
  +first_name : string
  +last_name : string
  +birthdate : date
  +gender : string
  +civil_status : string
  +contact_no : string
  +health_notes : text
}

class BhwAssignment {
  +id : int
  +user_id : int
  +zone_sitio : string
}

class VisitSchedule {
  +id : int
  +user_id : int
  +household_id : int
  +resident_id : int
  +scheduled_date : date
  +priority : string
  +status : string
}

class VisitLog {
  +id : int
  +schedule_id : int
  +user_id : int
  +resident_id : int
  +visit_date : datetime
  +blood_pressure : string
  +temperature : float
  +pulse_rate : int
  +remarks : text
  +latitude : double
  +longitude : double
  +accuracy_radius : float
}

class BarangaySetting {
  +id : int
  +barangay_name : string
  +municipality : string
  +province : string
  +center_latitude : double
  +center_longitude : double
}

class IsoEvaluation {
  +id : int
  +evaluator_type : string
  +q1_q24_scores : int
  +category_means : float
  +overall_mean : float
}

User "1" -- "0..*" BhwAssignment : assigned to >
Household "1" -- "1..*" Resident : has members >
User "1" -- "0..*" VisitSchedule : assigned to >
Household "1" -- "0..*" VisitSchedule : receives >
VisitSchedule "1" -- "0..1" VisitLog : results in >
User "1" -- "0..*" VisitLog : records >
Resident "1" -- "0..*" VisitLog : examined in >
@enduml
""",

    'figure6_sequence.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 14
skinparam dpi 200
skinparam shadowing false

actor "BHW" as Worker
participant "Web Browser\\n(Leaflet & HTML5)" as Browser
participant "VisitLogHandler\\n(Native PHP)" as Controller
participant "GeoLocationService\\n(Haversine Formula)" as Geo
participant "Database\\n(MySQL)" as DB

Worker -> Browser : Fill out visit log form & click submit
Browser -> Browser : Get GPS coordinates (Lat, Long, Accuracy)
Browser -> Controller : POST /visit_logs/store.php (form data + coordinates)
Controller -> Geo : validateCoordinates(latitude, longitude)
Geo -> Geo : Calculate distance from household/center
Geo --> Controller : Return distance and validation status
Controller -> DB : Insert record into visit_logs
Controller -> DB : Update visit_schedules status to 'Completed'
DB --> Controller : Confirm saved
Controller --> Browser : Return success message and redirect
Browser -> Browser : Refresh map view with new visit pin
Browser --> Worker : Show success confirmation
@enduml
""",

    'figure7_architecture.png': """
@startuml
skinparam defaultFontName "Times New Roman"
skinparam defaultFontSize 13
skinparam dpi 200
skinparam shadowing false

package "CLIENT TIER (Presentation Layer)" #F9F9F9 {
  [Desktop PCs\\n(Barangay Hall)] as PC
  [Laptops / Tablets\\n(Health Center)] as Laptop
  [Smartphones with GPS\\n(Field Visits by BHWs)] as Phone
}

package "APPLICATION TIER (Logic & Web Server Layer)" #F9F9F9 {
  [Apache HTTP Web Server (via XAMPP)] as Apache
  [Native PHP 8.x SPA Engine\\n• Authentication & Role Access\\n• Profiling & Visit Scheduling\\n• Haversine GPS Distance Verification\\n• Summary Report Engine] as NativePHP
}

package "DATA TIER (Database Layer)" #F9F9F9 {
  database "MySQL Relational Database\\n• Users & Zone / Sitio Assignments\\n• Households & Residents\\n• Visit Schedules & GPS Visit Logs\\n• ISO 25010 Evaluation Ratings" as MySQL
}

PC -down-> Apache : HTTP / HTTPS
Laptop -down-> Apache : HTTP / HTTPS
Phone -down-> Apache : HTTP / HTTPS
Apache -down-> NativePHP
NativePHP -down-> MySQL : SQL Queries / PDO Prepared Stmts
@enduml
"""
}

for filename, code in diagrams.items():
    filepath = os.path.join('Documentation/figures', filename)
    print(f"Generating {filename}...")
    try:
        png_data = server.processes(code.strip())
        with open(filepath, 'wb') as f:
            f.write(png_data)
        print(f"  -> Saved {filepath} ({len(png_data)} bytes)")
    except Exception as e:
        print(f"  -> ERROR for {filename}: {e}")

print("Diagram generation script finished.")
