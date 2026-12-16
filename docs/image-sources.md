# Hall picture sources

The 10 sample halls in `database/makanak.sql` are real halls in Bahrain. Each one has one picture in `uploads/`, taken from the hall's public Google Maps listing. The pictures were cropped and resized to 1200 px wide JPG files (under 300 KB) for the demo.

They are used only for this course project and are not our own work. The prices, capacities, facilities and descriptions in the database are sample values made up for the demo.

| # | Hall | File | Source page | Posted by |
|---|------|------|-------------|-----------|
| 1 | Fatima Kanoo Hall | `seed_hall_01.jpg` | [Google Maps listing](https://www.google.com/maps/place/Fatima+Kanoo+Hall/@26.2034388,50.5713536,17z/data=!4m6!3m5!1s0x3e49af19e5a68f93:0x31e1375f384ad853!8m2!3d26.2034388!4d50.5713536!16s%2Fg%2F1hf5c1k3v) | Google Maps user "AYA 2MRAK" (Jun 2026) |
| 2 | Al Dhahrani Events Hall | `seed_hall_02.jpg` | [Google Maps listing](https://www.google.com/maps/place/@26.163836,50.5388685,17z/data=!4m6!3m5!1s0x3e49af8143953add:0x374da191ba2e56f7!8m2!3d26.163836!4d50.5388685!16s%2Fg%2F11n2pxw7qw) | Google Maps user "Raed Ibrahim" (Mar 2024) |
| 3 | Bahrain Limo Hall | `seed_hall_03.jpg` | [Google Maps listing](https://www.google.com/maps/place/Bahrain+Limo+Hall/@26.2575912,50.631699,17z/data=!4m6!3m5!1s0x3e49a62944345a6d:0x1603ac47c1deb58d!8m2!3d26.2575912!4d50.631699!16s%2Fg%2F1hc1_jctz) | Google Maps user "Mahmudul Hassan" (Apr 2019) |
| 4 | Marmaris Hall 5 & 6 | `seed_hall_04.jpg` | [Google Maps listing](https://www.google.com/maps/place/Marmaris+Hall+5+%26+6/@26.2156627,50.5658308,17z/data=!4m6!3m5!1s0x3e49af6df64f3845:0xcb0f1c7d23fc2709!8m2!3d26.2156627!4d50.5658308!16s%2Fg%2F1vyn2bgr) | Owner on Google Maps (Jul 2026) |
| 5 | Ebrahim Kanoo Events Hall | `seed_hall_05.jpg` | [Google Maps listing](https://www.google.com/maps/place/@26.219671,50.5662506,17z/data=!4m6!3m5!1s0x3e49af6fcc97ccf5:0x9ad46f4fe401f50e!8m2!3d26.219671!4d50.5662506!16s%2Fg%2F11cnwf2lcr) | Google Maps user "Mohamed Al Hamad" (Dec 2022) |
| 6 | Shaikhan bin Ahmed Al Farsi Events Hall | `seed_hall_06.jpg` | [Google Maps listing](https://www.google.com/maps/place/Shaikhan+bin+Ahmed+Al+Farsi+Events+Hall/@26.138347,50.5583609,17z/data=!4m6!3m5!1s0x3e49ac324faa359b:0xfe8a8cd0abe01bdb!8m2!3d26.138347!4d50.5583609!16s%2Fg%2F11cp64gn2v) | Google Maps user "Mahmood Ali" (Sep 2022) |
| 7 | Sabika Al-Ansari Multipurpose Hall | `seed_hall_07.jpg` | [Google Maps listing](https://www.google.com/maps/place/Sabika+Al-Ansari+Multipurpose+Hall/@26.1838587,50.5395814,17z/data=!4m6!3m5!1s0x3e49af127f1b56ff:0xe5d66c19de6eb901!8m2!3d26.1838587!4d50.5395814!16s%2Fg%2F11sytzbt1r) | Google Maps user "Abdul Zahid Mohammed" (Jun 2025) |
| 8 | Al Hassan Hall – Busaiteen | `seed_hall_08.jpg` | [Google Maps listing](https://www.google.com/maps/place/@26.276365,50.5993467,17z/data=!4m6!3m5!1s0x3e49a7719e873d85:0x3147bde2af28f6f3!8m2!3d26.276365!4d50.5993467!16s%2Fg%2F11h8k3p1t_) | Google Maps user "wirtzI" (May 2025) |
| 9 | Al Bujairiya Hall – East Hidd | `seed_hall_09.jpg` | [Google Maps listing](https://www.google.com/maps/place/@26.2401739,50.6657718,17z/data=!4m6!3m5!1s0x3e49a9007c131e41:0x12ac712f91a0fc7a!8m2!3d26.2401739!4d50.6657718!16s%2Fg%2F11xd4p2rrt) | Owner on Google Maps (Sep 2025) |
| 10 | West Riffa Community Events Hall | `seed_hall_10.jpg` | [Google Maps listing](https://www.google.com/maps/place/@26.1230154,50.5389752,17z/data=!4m6!3m5!1s0x3e49adde17c5538f:0xdb3a9b65a7d0a30e!8m2!3d26.1230154!4d50.5389752!16s%2Fg%2F11h6lt6lp4) | Google Maps user "Abdul Zahid Mohammed" (May 2024) |

## Notes

- Bahrain Limo Hall (3), Ebrahim Kanoo (5) and West Riffa (10): the listings had no clean interior photo without people, so an outside picture of the building is used.
- Sabika Al-Ansari (7) and Al Hassan (8): the original photos were tall (portrait), so they were cropped to a landscape shape. For hall 7 the crop also leaves out a person standing at the side.
- Deleting a hall, deleting its owner or replacing its picture never deletes a `seed_hall_...` file (see `delete_hall_picture()` in `includes/auth.php`), so `database/makanak.sql` can always be imported again with all its pictures. Pictures uploaded by owners are still deleted as before.
