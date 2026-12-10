<?php

namespace App\Services;

class MotorChecklistConfig
{
    public const SECTION_LABELS = [
        'initial_inspection' => 'Repair & Work Details',
        'dismantling' => 'Dismantling Observations',
        'rewinding' => 'Rewinding Specifications',
        'mechanical' => 'Mechanical Repairs & Machining',
    ];

    public static function motorTypes(): array
    {
        return [
            'squirrel_cage' => 'Squirrel Cage Induction Motors',
            'dewatering_pump' => 'Dewatering Pumps',
            'submersible_pump' => 'Submersible Pumps',
            'monoblock_pump' => 'Monoblock Pumps',
            'vibrator_motor' => 'Vibrator Motors',
            'exhaust_fan' => 'Exhaust Fans',
            'single_phase' => 'Single-Phase Motors',
            'magnetic_brake_coil' => 'Magnetic Brake Coils',
            'dc_motor' => 'DC Motors',
            'slip_ring' => 'Slip Ring Motors',
            'ht_motor' => 'HT Motors (High-Tension Motors)',
            'generally' => 'Generally',
        ];
    }

    public static function checklists(): array
    {
        return [
            'squirrel_cage' => [
                'initial_inspection' => [
                    'motor_body_damage' => 'Motor Body Damage',
                    'mounting_damage' => 'Mounting / Foot Damage',
                    'shaft_rotation_jam' => 'Shaft Rotation Jammed',
                    'terminal_box_damage' => 'Terminal Box / Connection Plate Damage',
                    'cooling_fan_cover_damage' => 'Cooling Fan / Cover Damage',
                    'lead_wire_colour_bolts' => 'Lead Wire / Bolts / Studs Damaged',
                ],
                'dismantling' => [
                    'stator_winding_burnt' => 'Stator Winding Burnt / Blast',
                    'rotor_lamination_cage_damage' => 'Rotor Lamination / Cage Bars Damaged',
                    'stator_slots_damage' => 'Stator Slots / Core Damaged',
                    'de_bearing_jam' => 'DE Side Bearing Jam / Damaged',
                    'nde_bearing_jam' => 'NDE Side Bearing Jam / Damaged',
                ],
                'rewinding' => [
                    'stator_rewinding_required' => 'Stator Rewinding Required',
                    'slot_insulation_wedge_replace' => 'Slot Insulation & Wedge Replacement',
                    'varnish_vpi_impregnation' => 'Varnish / VPI & Baking Required',
                    'thermal_sensor_lead_replace' => 'Thermal Sensor / Lead Wire Replacement',
                ],
                'mechanical' => [
                    'de_shaft_bearing_seat_repair' => 'DE Shaft Bearing Seat Repair',
                    'nde_shaft_bearing_seat_repair' => 'NDE Shaft Bearing Seat Repair',
                    'de_endshield_housing_machining' => 'DE Endshield Housing Machining',
                    'nde_endshield_housing_machining' => 'NDE Endshield Housing Machining',
                    'rotor_balancing_required' => 'Rotor Dynamic Balancing Required',
                    'keyway_coupling_seat_repair' => 'Keyway / DE Coupling Seat Repair',
                ],
            ],
            'dewatering_pump' => [
                'initial_inspection' => [
                    'pump_casing_strainer_damage' => 'Pump Casing / Strainer Damaged',
                    'cable_entry_gland_damage' => 'Cable Entry / Waterproof Gland Damaged',
                    'impeller_rotation_jam' => 'Impeller / Shaft Rotation Jammed',
                    'discharge_flange_handle_damage' => 'Discharge Flange / Lifting Handle Damaged',
                ],
                'dismantling' => [
                    'stator_moisture_ingress' => 'Stator Winding Moisture / Burnt',
                    'mechanical_seal_leakage' => 'Mechanical Seal / Oil Chamber Leakage',
                    'impeller_wear_plate_damage' => 'Impeller / Wear Plate Eroded',
                    'de_nde_bearings_corroded' => 'DE / NDE Bearings Corroded or Jammed',
                ],
                'rewinding' => [
                    'submersible_stator_rewind' => 'Waterproof Stator Rewinding Required',
                    'epoxy_resin_sealing' => 'Epoxy / Resin End-Turn Sealing',
                    'moisture_thermal_sensor_replace' => 'Moisture / Thermal Protector Replacement',
                    'waterproof_cable_joint' => 'Waterproof Power Cable Jointing',
                ],
                'mechanical' => [
                    'mechanical_seal_orings_replace' => 'Mechanical Seal & O-Rings Replacement',
                    'shaft_sleeve_seal_seat_machining' => 'Shaft Sleeve / Seal Seat Machining',
                    'impeller_balancing_trimming' => 'Impeller Balancing / Clearance Setting',
                    'wear_ring_housing_machining' => 'Wear Ring / Seal Housing Machining',
                ],
            ],
            'submersible_pump' => [
                'initial_inspection' => [
                    'watertight_cable_joint_damage' => 'Watertight Cable / Splice Damaged',
                    'oil_chamber_seal_leak' => 'Oil / Water Seal Integrity Compromised',
                    'pump_bowl_stage_jam' => 'Pump Bowl / Stage Assembly Jammed',
                    'nrv_strainer_damage' => 'NRV / Suction Strainer Damaged',
                ],
                'dismantling' => [
                    'wet_oil_stator_burnt' => 'Wet / Oil-Filled Stator Winding Burnt',
                    'thrust_bearing_bush_wear' => 'Thrust Bearing / Carbon Bush Worn',
                    'rotor_stainless_shaft_bend' => 'Rotor / Stainless Shaft Bent or Scored',
                    'sand_guard_lip_seal_damage' => 'Sand Guard / Lip Seal Damaged',
                ],
                'rewinding' => [
                    'pvc_polywrap_rewinding' => 'PVC / Poly-Wrap Submersible Rewinding',
                    'winding_joint_vulcanizing' => 'Submersible Winding Joint Vulcanizing',
                    'stator_sleeve_seal_test' => 'Stator Sleeve / Pressure Leak Test',
                ],
                'mechanical' => [
                    'rotor_shaft_straightening' => 'Rotor Shaft Straightening / Grinding',
                    'journal_bush_sleeve_machining' => 'Journal / Bush Sleeve Machining',
                    'thrust_pad_kit_replacement' => 'Thrust Pad & Bearing Bush Replacement',
                    'coupling_spline_repair' => 'Pump-Motor Coupling / Spline Repair',
                ],
            ],
            'monoblock_pump' => [
                'initial_inspection' => [
                    'volute_casing_damage' => 'Pump Volute Casing Cracked / Damaged',
                    'suction_delivery_flange_damage' => 'Suction / Delivery Flanges Damaged',
                    'terminal_capacitor_box_damage' => 'Terminal / Capacitor Box Damaged',
                    'cooling_fan_cowl_damage' => 'Cooling Fan & Cowl Damaged',
                ],
                'dismantling' => [
                    'impeller_neck_ring_wear' => 'Impeller / Neck Ring Worn',
                    'mechanical_seal_gland_leak' => 'Mechanical Seal / Gland Leaking',
                    'stator_winding_burnt' => 'Stator Winding Burnt / Shorted',
                    'de_nde_bearings_jam' => 'DE / NDE Bearings Noisy or Jammed',
                ],
                'rewinding' => [
                    'main_aux_winding_rewind' => 'Main / Auxiliary Winding Rewind',
                    'capacitor_switch_check' => 'Capacitor / Centrifugal Switch Replace',
                    'varnish_baking_required' => 'Varnish Impregnation & Baking',
                ],
                'mechanical' => [
                    'shaft_seal_seat_machining' => 'Shaft Seal Seat & Bearing Seat Machining',
                    'impeller_balancing_required' => 'Impeller Balancing Required',
                    'bracket_endshield_bore_repair' => 'Bracket / Endshield Bore Repair',
                ],
            ],
            'vibrator_motor' => [
                'initial_inspection' => [
                    'heavy_body_mounting_cracks' => 'Heavy-Duty Body / Mounting Feet Cracked',
                    'eccentric_weight_cover_damage' => 'Eccentric Weight Covers Damaged',
                    'anti_vibration_gland_damage' => 'Anti-Vibration Cable Gland Damaged',
                    'terminal_block_epoxied_damage' => 'Terminal Block / Epoxy Seal Damaged',
                ],
                'dismantling' => [
                    'eccentric_weights_keys_wear' => 'Eccentric Weights / Keys Worn',
                    'heavy_roller_bearings_damage' => 'Cylindrical / Spherical Bearings Damaged',
                    'stator_winding_vibration_fault' => 'Stator Winding Loose / Burnt',
                    'endshield_oil_seals_damage' => 'Endshield Dust / Oil Seals Damaged',
                ],
                'rewinding' => [
                    'epoxy_vpi_rewind_required' => 'Epoxy Encapsulated / VPI Rewind',
                    'class_h_insulation_tiedown' => 'Class H Insulation & Heavy Tie-Down',
                    'vibration_proof_lead_anchoring' => 'Vibration-Proof Lead Anchoring',
                ],
                'mechanical' => [
                    'eccentric_shaft_journal_repair' => 'Eccentric Shaft Journal Repair',
                    'bearing_housing_bore_machining' => 'Bearing Housing Bore Machining',
                    'weight_keyway_bolts_replace' => 'Weight Keyway & High-Tensile Bolts',
                ],
            ],
            'exhaust_fan' => [
                'initial_inspection' => [
                    'mounting_frame_ring_damage' => 'Mounting Frame / Ring Bent or Rusted',
                    'blade_hub_assembly_damage' => 'Fan Blade / Hub Assembly Damaged',
                    'guard_louver_damage' => 'Safety Guard / Louver Damaged',
                    'terminal_box_cable_damage' => 'Terminal Box / Supply Cable Damaged',
                ],
                'dismantling' => [
                    'impeller_blade_pitch_crack' => 'Blade Pitch Distorted / Cracked',
                    'stator_winding_burnt' => 'Stator Winding Burnt / Open',
                    'ball_bearings_noisy_jam' => 'Ball Bearings Noisy or Jammed',
                    'motor_housing_mounts_damage' => 'Motor Housing / Stud Mounts Damaged',
                ],
                'rewinding' => [
                    'stator_rewinding_required' => 'Stator Rewinding Required',
                    'capacitor_speed_tap_check' => 'Capacitor / Speed Tap Replacement',
                    'anti_corrosion_varnish' => 'Anti-Corrosion Varnish Coating',
                ],
                'mechanical' => [
                    'blade_hub_shaft_fit_repair' => 'Blade Hub & Shaft Fit Repair',
                    'dynamic_fan_balancing' => 'Dynamic Fan Blade Balancing',
                    'mounting_bracket_shaft_machining' => 'Mounting Bracket / Shaft Machining',
                ],
            ],
            'single_phase' => [
                'initial_inspection' => [
                    'capacitor_housing_damage' => 'Start / Run Capacitor Housing Damaged',
                    'centrifugal_switch_cover_damage' => 'Centrifugal Switch Cover Damaged',
                    'terminal_box_lead_damage' => 'Terminal Box & Lead Wires Damaged',
                    'cooling_fan_cover_damage' => 'Cooling Fan & Cover Damaged',
                ],
                'dismantling' => [
                    'starting_running_winding_burnt' => 'Starting / Running Winding Burnt',
                    'centrifugal_switch_governor_fault' => 'Centrifugal Switch / Governor Faulty',
                    'de_nde_bearings_jam' => 'DE / NDE Bearings Jammed or Noisy',
                    'rotor_shaft_damage' => 'Rotor / Shaft Damaged',
                ],
                'rewinding' => [
                    'main_aux_coil_rewinding' => 'Main & Auxiliary Coil Rewinding',
                    'start_run_capacitor_replace' => 'Start / Run Capacitor Replacement',
                    'switch_contact_lead_replace' => 'Centrifugal Switch & Lead Replacement',
                ],
                'mechanical' => [
                    'shaft_bearing_seat_repair' => 'Shaft Bearing Seat Repair',
                    'endshield_housing_bore_repair' => 'Endshield Housing Bore Machining',
                    'keyway_pulley_seat_repair' => 'Keyway / Pulley Seat Repair',
                ],
            ],
            'magnetic_brake_coil' => [
                'initial_inspection' => [
                    'brake_coil_enclosure_damage' => 'Brake Coil Enclosure Damaged',
                    'rectifier_terminals_damage' => 'Rectifier / Supply Terminals Damaged',
                    'air_gap_cover_damage' => 'Air-Gap Inspection Cover / Dust Seal Damaged',
                    'mounting_bolts_springs_damage' => 'Mounting Bolts / Compression Springs Damaged',
                ],
                'dismantling' => [
                    'brake_coil_winding_burnt' => 'Brake Coil Winding Burnt / Shorted',
                    'armature_plate_springs_wear' => 'Armature Plate / Springs Worn or Warped',
                    'friction_disc_lining_wear' => 'Friction Disc / Lining Worn Below Limit',
                    'splined_hub_damage' => 'Splined Hub / Gear Teeth Damaged',
                ],
                'rewinding' => [
                    'dc_ac_brake_coil_rewinding' => 'DC / AC Brake Coil Rewinding',
                    'epoxy_potting_varnish' => 'Epoxy Potting / Varnish Insulation',
                    'rectifier_bridge_lead_replace' => 'Bridge Rectifier / Lead Replacement',
                ],
                'mechanical' => [
                    'armature_magnet_face_machining' => 'Armature / Magnet Face Machining',
                    'friction_plate_hub_repair' => 'Friction Plate / Splined Hub Repair',
                    'air_gap_calibration_shimming' => 'Air-Gap Calibration & Shimming',
                ],
            ],
            'dc_motor' => [
                'initial_inspection' => [
                    'commutator_cover_damage' => 'Commutator Inspection Cover Damaged',
                    'brush_holder_rocker_damage' => 'Brush Holder / Rocker Ring Damaged',
                    'terminal_box_interpole_leads' => 'Terminal Box / Field & Armature Leads Damaged',
                    'cooling_blower_filter_damage' => 'Cooling Blower / Air Filter Damaged',
                ],
                'dismantling' => [
                    'armature_winding_burnt' => 'Armature Winding Burnt / Open',
                    'commutator_bars_mica_damage' => 'Commutator Bars Grooved / Mica High',
                    'field_interpole_coils_fault' => 'Shunt / Series / Interpole Coils Faulty',
                    'carbon_brushes_springs_wear' => 'Carbon Brushes / Springs Worn',
                ],
                'rewinding' => [
                    'armature_rewinding_banding' => 'Armature Rewinding & Glass Banding',
                    'field_interpole_rewinding' => 'Field / Interpole Coil Rewinding',
                    'commutator_riser_soldering' => 'Commutator Riser Soldering & Varnish',
                ],
                'mechanical' => [
                    'commutator_turning_undercutting' => 'Commutator Turning & Mica Undercutting',
                    'brush_holder_alignment_check' => 'Brush Holder Alignment & Neutral Setting',
                    'shaft_bearing_seat_balancing' => 'Shaft Bearing Seat & Armature Balancing',
                ],
            ],
            'slip_ring' => [
                'initial_inspection' => [
                    'slip_ring_cover_window_damage' => 'Slip Ring Cover / Window Damaged',
                    'brush_gear_short_circuit_damage' => 'Brush Gear / Short-Circuiting Device Damaged',
                    'stator_rotor_terminal_box_damage' => 'Stator / Rotor Terminal Boxes Damaged',
                    'cooling_fan_cover_damage' => 'Cooling Fan & Cover Damaged',
                ],
                'dismantling' => [
                    'stator_winding_burnt' => 'Stator Winding Burnt / Earth Fault',
                    'wound_rotor_winding_burnt' => 'Wound Rotor Winding Burnt / Open',
                    'slip_rings_insulation_damage' => 'Slip Rings Grooved / Insulation Sleeve Damaged',
                    'carbon_brushes_holders_wear' => 'Carbon Brushes & Holders Worn',
                ],
                'rewinding' => [
                    'stator_rewinding_required' => 'Stator Rewinding Required',
                    'rotor_rewinding_banding' => 'Wound Rotor Rewinding & Banding',
                    'slip_ring_lead_brazing_vpi' => 'Slip Ring Lead Brazing & VPI',
                ],
                'mechanical' => [
                    'slip_ring_turning_polishing' => 'Slip Ring Turning & Polishing',
                    'brush_holder_spring_tension' => 'Brush Holder & Spring Tensioning',
                    'shaft_bearing_dynamic_balancing' => 'Shaft Bearing Seats & Dynamic Balancing',
                ],
            ],
            'ht_motor' => [
                'initial_inspection' => [
                    'ht_terminal_box_stress_cone' => 'HT Terminal Box / Stress Cones Damaged',
                    'rtd_btd_junction_box_damage' => 'RTD / BTD Junction Boxes Damaged',
                    'space_heater_cooling_ducts' => 'Space Heater / Cooling Ducts Damaged',
                    'frame_grounding_pads_damage' => 'Frame / Grounding Pads Damaged',
                ],
                'dismantling' => [
                    'stator_form_coils_fault' => 'Stator Form-Wound Coils Damaged / Faulty',
                    'corona_slot_wedge_degradation' => 'Corona Protection / Slot Wedges Degraded',
                    'rotor_cage_end_rings_crack' => 'Rotor Cage / End Rings Cracked',
                    'insulated_bearing_nde_fault' => 'Insulated Bearing (NDE) Insulation Failed',
                ],
                'rewinding' => [
                    'ht_form_coil_rewinding' => 'HT Form-Coil Rewinding (3.3kV/6.6kV/11kV)',
                    'vpi_vacuum_impregnation' => 'Vacuum Pressure Impregnation (VPI)',
                    'anti_corona_surge_tan_delta' => 'Anti-Corona Paint & Surge / Tan-Delta Test',
                    'rtd_space_heater_replace' => 'RTD Sensors & Space Heater Replacement',
                ],
                'mechanical' => [
                    'insulated_bearing_housing_repair' => 'Insulated Bearing Housing Sleeve Repair',
                    'shaft_journal_coupling_machining' => 'Shaft Journal & Coupling Machining',
                    'precision_dynamic_balancing' => 'Precision Dynamic Rotor Balancing',
                ],
            ],
            'generally' => [
                'initial_inspection' => [
                    'body_housing_damage' => 'Body / Housing Damaged',
                    'mounting_base_damage' => 'Mounting / Base Damaged',
                    'terminal_box_lead_damage' => 'Terminal Box / Lead Wires Damaged',
                    'cooling_fan_cover_damage' => 'Cooling Fan / Cover Damaged',
                    'shaft_rotation_jam' => 'Shaft Rotation Jammed',
                ],
                'dismantling' => [
                    'winding_burnt_shorted' => 'Winding Burnt / Shorted',
                    'rotor_core_lamination_damage' => 'Rotor / Core Lamination Damaged',
                    'de_nde_bearings_fault' => 'DE / NDE Bearings Worn or Jammed',
                    'endshield_housing_damage' => 'Endshield / Bearing Housing Damaged',
                ],
                'rewinding' => [
                    'rewinding_required' => 'Rewinding Required',
                    'insulation_slot_wedge_replace' => 'Insulation & Slot Wedge Replacement',
                    'varnish_baking_required' => 'Varnish Impregnation & Baking Required',
                ],
                'mechanical' => [
                    'shaft_bearing_seat_machining' => 'Shaft / Bearing Seat Machining',
                    'endshield_bore_sleeving' => 'Endshield Bore / Sleeving Repair',
                    'dynamic_balancing_required' => 'Dynamic Balancing Required',
                ],
            ],
        ];
    }

    public static function forMotorType(?string $motorType): array
    {
        if (!$motorType) {
            return [];
        }

        return static::checklists()[$motorType] ?? [];
    }
}
