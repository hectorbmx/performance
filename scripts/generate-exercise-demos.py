"""Build the exercise GIFs and their Ionic lookup from the two Laravel catalogs.

Run from any directory with Python 3 and ImageMagick on PATH.
"""
from concurrent.futures import ThreadPoolExecutor
import json
from pathlib import Path
import subprocess
from tempfile import TemporaryDirectory

APP = Path(__file__).resolve().parents[1]
DATA = APP.parent / 'coach/database/data'
ASSETS = APP / 'src/assets/exercise-demos'
REGISTRY = APP / 'src/app/pages/workout-builder/exercise-demos.generated.ts'
INK, BLUE, SKIN, STEEL, PAD = '#243857', '#1268c4', '#bf795b', '#7489a3', '#354d69'

GROUPS = {
    'squat': 'back_squat front_squat high_bar_squat low_bar_squat box_squat goblet_squat dumbbell_front_squat bodyweight_squat smith_squat hack_squat belt_squat',
    'press_legs': 'leg_press single_leg_press leg_press_calf_raise',
    'split': 'split_squat_dumbbell split_squat_barbell bulgarian_split_squat reverse_lunge_dumbbell forward_lunge_dumbbell walking_lunge_dumbbell lateral_lunge_dumbbell',
    'step': 'step_up_dumbbell step_up_bodyweight',
    'extend': 'leg_extension single_leg_extension',
    'hinge': 'romanian_deadlift dumbbell_romanian_deadlift single_leg_romanian_deadlift conventional_deadlift sumo_deadlift trap_bar_deadlift good_morning cable_pull_through',
    'bridge': 'hip_thrust_barbell hip_thrust_machine glute_bridge single_leg_glute_bridge',
    'kickback': 'cable_glute_kickback',
    'curl_legs': 'seated_leg_curl lying_leg_curl standing_leg_curl slider_leg_curl stability_ball_leg_curl',
    'hip_side': 'hip_abduction_machine cable_hip_abduction hip_adduction_machine',
    'ankle': 'standing_calf_raise seated_calf_raise tibialis_raise',
    'bench': 'bench_press incline_barbell_press dumbbell_bench_press incline_dumbbell_press smith_bench_press dumbbell_fly lying_ez_extension',
    'chest': 'machine_chest_press pec_deck cable_fly',
    'pushup': 'push_up',
    'vertical_pull': 'lat_pulldown neutral_lat_pulldown pull_up assisted_pull_up straight_arm_pulldown',
    'row': 'barbell_row dumbbell_row seated_cable_row chest_supported_row machine_row face_pull',
    'overhead': 'barbell_shoulder_press dumbbell_shoulder_press machine_shoulder_press overhead_cable_extension dumbbell_overhead_extension',
    'side_raise': 'dumbbell_lateral_raise cable_lateral_raise reverse_pec_deck rear_delt_fly dumbbell_shrug',
    'elbow': 'barbell_curl ez_bar_curl dumbbell_curl incline_dumbbell_curl hammer_curl cable_curl triceps_pushdown rope_pushdown',
}
FAMILY = {code: family for family, codes in GROUPS.items() for code in codes.split()}
CUES = {
    'squat': ('Flexiona caderas y rodillas al bajar.', 'Vuelve a ponerte de pie con control.'),
    'press_legs': ('Baja la plataforma con control.', 'Empuja manteniendo el cuerpo apoyado.'),
    'split': ('Baja flexionando la rodilla de apoyo.', 'Empuja con el pie de apoyo para subir.'),
    'step': ('Apoya todo el pie en el cajón y sube.', 'Desciende con control.'),
    'extend': ('Extiende la rodilla para elevar el rodillo.', 'Baja el rodillo con control.'),
    'hinge': ('Lleva la cadera hacia atrás con la espalda neutra.', 'Extiende la cadera para regresar.'),
    'bridge': ('Empuja con el pie de apoyo y eleva la cadera.', 'Baja sin arquear la espalda.'),
    'kickback': ('Lleva la pierna hacia atrás sin girar la pelvis.', 'Regresa con control.'),
    'curl_legs': ('Flexiona la rodilla para acercar el talón.', 'Extiende la pierna lentamente.'),
    'hip_side': ('Mueve la pierna desde la cadera.', 'Regresa con control y mantén el torso estable.'),
    'ankle': ('Mueve el pie desde el tobillo.', 'Regresa despacio con la pierna estable.'),
    'bench': ('Mantén el apoyo en el banco.', 'Mueve la carga con control en el recorrido ilustrado.'),
    'chest': ('Mantén el torso estable mientras mueves los brazos hacia delante.', 'Regresa con control.'),
    'pushup': ('Baja el pecho manteniendo el cuerpo alineado.', 'Empuja el suelo para subir.'),
    'vertical_pull': ('Mantén el torso estable durante el tirón.', 'Vuelve a extender los brazos con control.'),
    'row': ('Tira hacia el cuerpo.', 'Extiende los brazos al regresar.'),
    'overhead': ('Mantén el torso estable mientras mueves la carga.', 'Regresa a la posición inicial con control.'),
    'side_raise': ('Eleva la carga con control.', 'Baja despacio y evita balancearte.'),
    'elbow': ('Mantén los brazos cerca del torso durante el movimiento.', 'Regresa con control.'),
}


class Drawing:
    def __init__(self):
        self.parts = [
            '<svg xmlns="http://www.w3.org/2000/svg" width="420" height="260" viewBox="0 0 420 260">',
            '<rect width="420" height="260" fill="#eff6ff"/>',
        ]
        self.line([(45, 226), (375, 226)], '#c5d8ef', 3)

    def line(self, points, color, width):
        segments = ' L '.join(f'{x} {y}' for x, y in points)
        self.parts.append(f'<path d="M {segments}" fill="none" stroke="{color}" stroke-width="{width}" stroke-linecap="round" stroke-linejoin="round"/>')

    def box(self, x, y, w, h, color=PAD):
        self.parts.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="4" fill="{color}"/>')

    def dot(self, p, r, color):
        x, y = p
        self.parts.append(f'<circle cx="{x}" cy="{y}" r="{r}" fill="{color}"/>')

    def bench(self, a, b):
        self.line([a, b], PAD, 12)
        for x, y in (a, b):
            self.line([(x, y + 5), (x, 222)], STEEL, 7)

    def actor(self, hip, shoulder, legs, arms, head=None):
        for knee, foot in legs:
            self.line([hip, knee, foot], INK, 15)
            self.line([foot, (foot[0] + 11, foot[1] + 2)], INK, 9)
        self.line([hip, shoulder], BLUE, 23)
        if head is None:
            hx, hy = shoulder[0] - hip[0], shoulder[1] - hip[1]
            scale = 25 / (hx * hx + hy * hy) ** .5
            head = (round(shoulder[0] + hx * scale), round(shoulder[1] + hy * scale))
        self.line([shoulder, head], SKIN, 8)
        self.dot(head, 12, SKIN)
        self.dot((head[0] - 3, head[1] - 7), 7, INK)
        for elbow, hand in arms:
            self.line([shoulder, elbow, hand], SKIN, 9)
        self.dot(hip, 4, '#f2b354')

    def weight(self, p, style):
        x, y = p
        if style in {'bar', 'ez'}:
            shaft = [(x - 35, y), (x + 35, y)]
            if style == 'ez':
                shaft = [(x - 35, y), (x - 19, y), (x - 9, y - 5), (x + 9, y - 5), (x + 19, y), (x + 35, y)]
            self.line(shaft, STEEL, 5)
            self.box(x - 32, y - 12, 11, 24)
            self.box(x + 21, y - 12, 11, 24)
        elif style == 'trap':
            self.line([(x - 32, y), (x - 23, y - 9), (x + 23, y - 9), (x + 32, y), (x + 23, y + 9), (x - 23, y + 9), (x - 32, y)], STEEL, 4)
            self.box(x - 30, y - 11, 9, 22)
            self.box(x + 21, y - 11, 9, 22)
        elif style == 'dumbbell':
            self.line([(x - 13, y), (x + 13, y)], STEEL, 5)
            self.box(x - 15, y - 8, 8, 16)
            self.box(x + 7, y - 8, 8, 16)
        elif style == 'hammer':
            self.line([(x, y - 13), (x, y + 13)], STEEL, 5)
            self.box(x - 8, y - 15, 16, 8)
            self.box(x - 8, y + 7, 16, 8)

    def cable(self, hand, anchor):
        x, y = anchor
        self.box(x - 8, 40, 16, 182, STEEL)
        self.dot(anchor, 6, PAD)
        self.line([anchor, hand], PAD, 3)

    def finish(self):
        return ''.join(self.parts) + '</svg>'


def pose(code, phase):
    d = Drawing()
    family = FAMILY[code]
    hip, shoulder = (182, 138), (185, 89)
    legs = [((181, 176), (182, 216))]
    arms = [((191, 120), (195, 151))]
    additions = []
    head = None
    if family == 'squat':
        hip = [(180, 130), (165, 150), (155, 173)][phase]
        shoulder = (hip[0] + [3, 14, 24][phase], hip[1] - 49)
        legs = [([(181, 173), (196, 176), (209, 177)][phase], (183, 216))]
        hand = (shoulder[0] + 21, shoulder[1] + 11)
        arms = [((hand[0] + 6, hand[1] + 18), hand)]
        if code == 'box_squat':
            d.box(115, 182, 59, 43)
        if code in {'smith_squat', 'hack_squat'}:
            tilt = 36 if code == 'hack_squat' else 0
            for x in (126, 225):
                d.line([(x - tilt, 54), (x, 223)], STEEL, 6)
            if tilt:
                d.line([(hip[0] - 11, hip[1]), (shoulder[0] - 11, shoulder[1])], PAD, 13)
        if code == 'belt_squat':
            d.box(153, 218, 70, 8)
            d.line([hip, (hip[0], 217)], STEEL, 4)
        elif code == 'bodyweight_squat':
            arms = [((shoulder[0] + 29, shoulder[1] + 2), (shoulder[0] + 54, shoulder[1] + 4))]
        elif 'dumbbell' in code or 'goblet' in code:
            additions.append((hand, 'dumbbell'))
            if 'front' in code:
                additions.append(((hand[0] - 20, hand[1] - 5), 'dumbbell'))
        else:
            height = {'low_bar_squat': 8, 'high_bar_squat': -7}.get(code, -1)
            bar = (shoulder[0] + (13 if code == 'front_squat' else -10), shoulder[1] + height)
            arms = [((hand[0], hand[1] + 7), bar)]
            additions.append((bar, 'bar'))
    elif family == 'split':
        side = 'lateral' in code
        travel = phase * (20 if side else 11 if code.startswith('walking') else 0)
        hip = (192 + travel, 137 + 14 * phase)
        shoulder = (hip[0] + (8 if side else 0), hip[1] - 47)
        front = 233 + (17 if side else 0)
        rear_x = [172, 148, 142][phase] if 'reverse' in code else 142
        front = [191, 228, 240][phase] if 'forward_lunge' in code or 'walking' in code else front
        rear_y = 191 if 'bulgarian' in code else 217
        if rear_y == 191:
            d.bench((117, 198), (154, 198))
        legs = [((165, 176 + phase * 8), (rear_x, rear_y)), ((211 + (20 * phase if side else 0), 169 + 9 * phase), (front, 217))]
        hand = (shoulder[0] + 16, shoulder[1] + 55)
        arms = [((hand[0], hand[1] - 28), hand)]
        if 'barbell' in code:
            hand = (shoulder[0] - 7, shoulder[1])
            arms = [((shoulder[0] + 14, shoulder[1] + 20), hand)]
        additions.append((hand, 'bar' if 'barbell' in code else 'dumbbell'))
    elif family == 'step':
        d.box(213, 170, 79, 55)
        hip = [(171, 132), (198, 108), (240, 81)][phase]
        shoulder = (hip[0] + 7, hip[1] - 43)
        legs = [([(219, 147), (233, 136), (243, 122)][phase], (247, 163)),
                ([(156, 172), (171, 161), (232, 129)][phase], [(154, 217), (177, 197), (226, 163)][phase])]
        hand = (shoulder[0] + 2, shoulder[1] + 55)
        arms = [((shoulder[0] + 8, shoulder[1] + 29), hand)]
        if 'dumbbell' in code:
            additions.append((hand, 'dumbbell'))
    elif family == 'hinge':
        deep = code in {'conventional_deadlift', 'sumo_deadlift', 'trap_bar_deadlift'}
        hip = (180 - phase * 15, 130 + (phase * 11 if deep else phase * 2))
        shoulder = (hip[0] + 24 * phase, hip[1] - [49, 42, 20][phase])
        foot = (186, 216)
        legs = [((184 + (phase * 7 if deep else 3), 173), foot)]
        if 'single_leg' in code:
            legs.append(([(164, 175), (141, 161), (116, 146)][phase], [(161, 215), (108, 182), (75, 157)][phase]))
        if code == 'sumo_deadlift':
            legs.append(((153 - phase * 4, 173), (141, 216)))
        hand = (shoulder[0] + 14, min(shoulder[1] + 56, 207))
        if code == 'good_morning':
            hand = (shoulder[0] - 7, shoulder[1] - 2)
            arms = [((shoulder[0] + 15, shoulder[1] + 17), hand)]
            additions.append((hand, 'bar'))
        else:
            arms = [((hand[0] - 4, hand[1] - 25), hand)]
            if code == 'cable_pull_through':
                hand = (hip[0] + 24, hip[1] + 17)
                arms = [((shoulder[0] + 8, shoulder[1] + 20), hand)]
                d.cable(hand, (100, 201))
            else:
                additions.append((hand, 'trap' if 'trap' in code else 'dumbbell' if 'dumbbell' in code or 'single_leg' in code else 'bar'))
    elif family == 'press_legs':
        d.bench((107, 165), (148, 194))
        d.line([(222, 179), (312, 74)], STEEL, 7)
        hip, shoulder = (154, 180), (111, 149)
        calf = 'calf' in code
        foot = (273 + (0 if calf else phase * 13), 145 - (phase * 5 if calf else phase * 13))
        knee = (211 + phase * 4, 123 - phase * 3)
        legs = [(knee, foot)]
        if code == 'single_leg_press':
            legs.append(((189, 150), (201, 172)))
        d.line([(foot[0] - 5, foot[1] - 21), (foot[0] + 17, foot[1] + 18)], PAD, 13)
        arms = [((133, 166), (153, 171))]
    elif family == 'extend':
        d.bench((143, 158), (204, 158))
        d.line([(145, 157), (145, 102)], PAD, 11)
        hip, shoulder = (161, 146), (157, 94)
        foot = [(214, 207), (244, 183), (262, 151)][phase]
        legs = [((209, 147), foot)]
        if code.startswith('single'):
            legs.insert(0, ((198, 155), (198, 208)))
        d.line([(208, 149), foot], STEEL, 5)
        d.dot((foot[0] + 5, foot[1] - 8), 8, PAD)
        arms = [((175, 117), (190, 148))]
    elif family == 'bridge':
        bench = 'thrust' in code
        shoulder = (134, 152 if bench else 203)
        if bench:
            d.bench((96, 161), (140, 161))
        hip = (191, (182 if bench else 208) - phase * (15 if bench else 19))
        knee, foot = (241, 166 - phase * 4), (251, 216)
        legs = [(knee, foot)]
        if code.startswith('single'):
            legs.append(((242, 149 - phase * 5), (279, 126 - phase * 5)))
        arms = [((162, shoulder[1] + 7), (186, hip[1] - 7))]
        head = (108, shoulder[1] + 1)
        if 'barbell' in code:
            additions.append(((hip[0], hip[1] - 10), 'bar'))
        if 'machine' in code:
            d.line([(187, 217), (222, 213), (hip[0], hip[1] - 11)], STEEL, 7)
            additions.append(((hip[0], hip[1] - 9), 'dumbbell'))
    elif family in {'kickback', 'hip_side', 'ankle', 'curl_legs'}:
        hip, shoulder, legs, arms, head = isolation(d, code, phase)
    else:
        hip, shoulder, legs, arms, head, additions = upper(d, code, phase)
    d.actor(hip, shoulder, legs, arms, head)
    for point, style in additions:
        d.weight(point, style)
    return d.finish()


def isolation(d, code, phase):
    hip, shoulder, legs, arms = (179, 134), (180, 82), [((179, 174), (181, 216))], [((201, 112), (226, 109))]
    head = None
    if code == 'cable_glute_kickback':
        foot = (169 - phase * 20, 216 - phase * 9)
        legs.append(((172 - phase * 10, 174 - phase * 4), foot))
        d.cable(foot, (294, 201))
        shoulder = (190, 85)
    elif code in {'hip_abduction_machine', 'hip_adduction_machine', 'cable_hip_abduction'}:
        gap = (15 + phase * 19) if code != 'hip_adduction_machine' else (53 - phase * 18)
        if code.startswith('cable'):
            foot = (175 - gap, 216 - phase * 9)
            d.cable(foot, (276, 204))
            legs.append(((179 - gap // 2, 174), foot))
        else:
            d.bench((153, 151), (205, 151))
            hip, shoulder = (182, 139), (182, 82)
            legs = [((182 + side * gap, 167), (182 + side * (gap + 7), 207)) for side in (-1, 1)]
            for side in (-1, 1):
                d.box(180 + side * (gap + (-7 if code == 'hip_adduction_machine' else 8)), 157, 10, 23)
    elif code == 'seated_calf_raise':
        d.bench((129, 153), (181, 153))
        d.box(214, 215, 42, 10)
        hip, shoulder = (156, 141), (152, 91)
        knee, foot = (213, 148 - phase * 4), (216, 211 - phase * 7)
        legs, arms = [(knee, foot)], [((172, 119), (204, 143))]
        d.line([(198, knee[1] - 9), (234, knee[1] - 9)], PAD, 11)
        d.line([foot, (233, 213)], SKIN, 7)
    elif code in {'standing_calf_raise', 'tibialis_raise'}:
        calf = code == 'standing_calf_raise'
        lift = phase * 6 if calf else 0
        hip, shoulder = (180, 138 - lift), (182, 85 - lift)
        foot = (182, 216 - lift)
        legs = [((181, 176 - lift), foot)]
        d.box(134, 215 if calf else 220, 82, 9)
        d.line([(140, 62), (140, 216)], STEEL, 7)
        if calf:
            d.line([(145, 84 - lift), (194, 84 - lift)], PAD, 9)
            d.line([foot, (199, 214)], SKIN, 8)
        else:
            d.line([foot, (204, 215 - phase * 8)], BLUE, 10)
        arms = [((195, 119 - lift), (141, 116 - lift))]
    elif 'lying' in code or 'slider' in code or 'ball' in code:
        lying = 'lying' in code
        shoulder = (127, 148 if lying else 202)
        hip = (182, 150 if lying else 179 - phase * 6)
        if lying:
            d.bench((98, 158), (214, 158))
            foot = [(284, 157), (272, 126), (233, 102)][phase]
            legs = [((229, 151), foot)]
            d.dot((foot[0] + 3, foot[1] + 8), 8, PAD)
        else:
            foot = (286 - phase * 26, 181 if 'ball' in code else 216)
            legs = [((231 - phase * 8, 173 - phase * 12), foot)]
            if 'ball' in code:
                d.dot((foot[0], 207), 20, STEEL)
            else:
                d.box(foot[0] - 9, 219, 31, 5, STEEL)
        arms = [((115, shoulder[1] + 3), (102, shoulder[1] + 10))]
        head = (101, shoulder[1] - 1)
    elif 'seated' in code:
        d.bench((133, 157), (193, 157))
        d.line([(135, 156), (135, 95)], PAD, 10)
        hip, shoulder = (148, 145), (146, 89)
        foot = [(265, 153), (238, 180), (202, 204)][phase]
        legs, arms = [((206, 145), foot)], [((164, 113), (197, 147))]
        d.dot((foot[0], foot[1] + 7), 8, PAD)
    else:
        d.line([(228, 82), (228, 218)], STEEL, 8)
        foot = [(167, 215), (150, 194), (128, 168)][phase]
        legs.append(((172, 174), foot))
        d.dot((foot[0] - 6, foot[1] + 6), 8, PAD)
    return hip, shoulder, legs, arms, head


def upper(d, code, phase):
    family = FAMILY[code]
    hip, shoulder = (178, 137), (178, 85)
    legs = [((179, 175), (179, 216))]
    arms, weights = [], []
    head = None
    style = 'dumbbell' if 'dumbbell' in code or 'rear_delt' in code else 'bar'
    if 'ez' in code:
        style = 'ez'
    if code == 'hammer_curl':
        style = 'hammer'
    if family == 'bench':
        incline = 'incline' in code
        d.bench((119, 121 if incline else 163), (246, 163))
        if 'smith' in code or style == 'bar':
            d.line([(107, 61), (107, 224)], STEEL, 6)
        if 'smith' in code:
            d.line([(184, 61), (184, 224)], STEEL, 6)
            d.line([(107, 61), (184, 61)], STEEL, 6)
        hip, shoulder = (215, 151), (142, 113 if incline else 149)
        legs = [((250, 169), (241, 215))]
        head = (118, shoulder[1] - 7)
        if code == 'dumbbell_fly':
            hand = [(94, 111), (126, 86), (155, 78)][phase]
            elbow = [(120, 124), (135, 108), (151, 110)][phase]
        elif code == 'lying_ez_extension':
            elbow = (148, 94)
            hand = [(120, 107), (129, 78), (151, 66)][phase]
        else:
            elbow = (167 - phase * 9, shoulder[1] - 13 - phase * 11)
            hand = (150, shoulder[1] - 27 - phase * 17)
        arms = [(elbow, hand)]
        weights = [(hand, style)]
    elif family == 'pushup':
        hip, shoulder = (225, 163 + phase * 9), (151, 145 + phase * 13)
        legs = [((263, 194 + phase * 3), (305, 215))]
        arms = [((158 + phase * 11, 182 + phase * 7), (155, 216))]
        head = (125, shoulder[1] - 5)
    elif family == 'chest':
        fly = code != 'machine_chest_press'
        if code != 'cable_fly':
            hip, shoulder = (185, 151), (184, 91)
            d.bench((160, 163), (205, 163))
            d.line([(158, 162), (158, 77)], PAD, 10)
            legs = [((216, 160), (211, 215))]
        hand = (211 + phase * 14, 110 - (phase * 4 if fly else 0))
        elbow = (196 + phase * 9, 127 - (phase * 6 if fly else 0))
        arms = [(elbow, hand)]
        if code == 'cable_fly':
            arms.append(((160 + phase * 18, 107), (144 + phase * 43, 105)))
            d.cable(hand, (293, 89))
            d.cable(arms[1][1], (102, 89))
        else:
            d.line([(274, 142), hand], STEEL, 5)
            d.box(hand[0] - 4, hand[1] - 8, 9, 16)
    elif family == 'vertical_pull':
        standing = code == 'straight_arm_pulldown'
        pulling_up = 'pull_up' in code
        bar = (183, 44)
        if standing:
            hand = [(241, 75), (226, 111), (196, 151)][phase]
            arms = [(((shoulder[0] + hand[0]) // 2, (shoulder[1] + hand[1]) // 2 + 4), hand)]
            d.cable(hand, (300, 44))
        elif pulling_up:
            hip, shoulder = (181, 175 - phase * 15), (181, 125 - phase * 15)
            legs = [((170, 194 - phase * 15), (155, 215 - phase * 15))]
            arms = [((208 + phase * 5, 85 - phase * 7), bar)]
            d.line([(108, 43), (252, 43)], PAD, 7)
            d.line([(108, 43), (108, 223)], STEEL, 7)
            if 'assisted' in code:
                d.line([(120, 194 - phase * 15), (185, 194 - phase * 15)], PAD, 10)
        else:
            hip, shoulder = (180, 154), (175, 105)
            legs = [((221, 159), (230, 214))]
            d.bench((148, 165), (203, 165))
            d.line([(194, 151), (222, 151)], PAD, 10)
            hand = (193, 46 + phase * 22)
            arms = [((211 + phase * 3, 76 + phase * 11), hand)]
            d.cable(hand, (275, 37))
            weights = [(hand, style)] if 'neutral' not in code else [(hand, 'dumbbell')]
    elif family == 'row':
        seated = code in {'seated_cable_row', 'machine_row'}
        if seated:
            hip, shoulder = (151, 158), (151, 104)
            legs = [((216, 170), (242, 204))]
            d.bench((119, 170), (172, 170))
        elif code in {'barbell_row', 'dumbbell_row', 'chest_supported_row'}:
            hip, shoulder = (158, 146), (216, 117)
            legs = [((167, 178), (175, 216))]
            if code != 'barbell_row':
                d.bench((199, 141), (248, 123) if code == 'chest_supported_row' else (273, 141))
        if code == 'face_pull':
            hand = (245 - phase * 21, 84)
        elif seated:
            hand = (221 - phase * 21, 127)
        else:
            hand = (220 - phase * 10, 184 - phase * 23)
        elbow = (hand[0] - phase * 15, (hand[1] + shoulder[1]) // 2 + phase * 5)
        arms = [(elbow, hand)]
        if code == 'dumbbell_row':
            arms.append(((239, 127), (251, 139)))
        if seated or code == 'face_pull':
            d.cable(hand, (294, hand[1] if code != 'seated_cable_row' else 157))
        else:
            weights = [(hand, style)]
    elif family == 'overhead':
        if 'shoulder_press' in code and 'barbell' not in code:
            hip, shoulder = (182, 153), (181, 106)
            legs = [((222, 159), (217, 215))]
            d.bench((152, 166), (207, 166))
            d.line([(158, 158), (158, 99)], PAD, 11)
        extension = 'extension' in code
        elbow = (shoulder[0] + 7, shoulder[1] - 36) if extension else (shoulder[0] + 27 - phase * 11, shoulder[1] + 19 - phase * 24)
        hand = (shoulder[0] - (23 - phase * 12), shoulder[1] - 18 - phase * 21) if extension else (elbow[0] + 4, elbow[1] - 25)
        arms = [(elbow, hand)]
        if 'cable' in code:
            d.cable(hand, (95, 193))
        elif 'machine' in code:
            d.line([(242, 117), hand], STEEL, 6)
            d.line([(242, 117), (243, 216)], STEEL, 6)
        else:
            weights = [(hand, style)]
    elif family == 'side_raise':
        if code == 'dumbbell_shrug':
            shoulder = (178, 89 - phase * 6)
            for direction in (-1, 1):
                hand = (178 + 32 * direction, 157 - phase * 6)
                arms.append(((178 + 28 * direction, 119 - phase * 6), hand))
                weights.append((hand, style))
        else:
            if code == 'rear_delt_fly':
                hip, shoulder = (178, 145), (208, 104)
            if code == 'reverse_pec_deck':
                hip, shoulder = (179, 154), (177, 91)
                d.bench((152, 166), (201, 166))
                d.line([(205, 165), (205, 85)], PAD, 10)
                legs = [((215, 164), (214, 215))]
            for direction in (-1, 1):
                hand = (shoulder[0] + (24 + phase * 20) * direction, shoulder[1] + 62 - phase * 26)
                arms.append(((shoulder[0] + (21 + phase * 11) * direction, shoulder[1] + 37 - phase * 16), hand))
                if 'cable' in code:
                    d.cable(hand, (shoulder[0] + 104 * direction, 210))
                    break
                if code == 'reverse_pec_deck':
                    d.line([(shoulder[0] + 88 * direction, 112), hand], STEEL, 5)
                else:
                    weights.append((hand, style))
    else:
        if code == 'incline_dumbbell_curl':
            d.bench((133, 90), (189, 164))
            hip, shoulder = (187, 152), (144, 99)
            legs = [((223, 161), (217, 215))]
        elbow = (shoulder[0] + 15, shoulder[1] + 39)
        pushdown = 'pushdown' in code
        arc = [(8, 29), (30, 8), (18, -27)]
        dx, dy = arc[2 - phase if pushdown else phase]
        hand = (elbow[0] + dx, elbow[1] + dy)
        arms = [(elbow, hand)]
        if 'cable' in code or pushdown:
            anchor = (272, 48 if pushdown else 202)
            if code == 'rope_pushdown':
                junction = (hand[0] + 12, hand[1] - 15)
                d.cable(junction, anchor)
                d.line([hand, junction, (hand[0] + 6, hand[1] + 9)], INK, 4)
            else:
                d.cable(hand, anchor)
        else:
            weights = [(hand, style)]
    return hip, shoulder, legs, arms, head, weights


def generate(code):
    with TemporaryDirectory() as tmp:
        files = []
        for phase in range(3):
            frame = Path(tmp) / f'{phase}.svg'
            frame.write_text(pose(code, phase), encoding='utf-8')
            files.append(str(frame))
        gif = ASSETS / f'{code}.gif'
        png = ASSETS / f'{code}.png'
        subprocess.run(['magick', '-delay', '80', files[0], '-delay', '45', files[1], '-delay', '80', files[2],
                        '-delay', '45', files[1], '-loop', '0', '-layers', 'Optimize', str(gif)], check=True)
        subprocess.run(['magick', str(gif) + '[0]', str(png)], check=True)


def main():
    rows = {}
    for region in ('lower_body', 'upper_body'):
        catalog = json.loads((DATA / f'workout_{region}_v1.json').read_text(encoding='utf-8-sig'))
        for entry in catalog['exercises']:
            rows[f'{region}_{entry["code"]}'] = entry['code']
    assert set(rows.values()) == FAMILY.keys() | {'back_extension'}, 'Update pose definitions to match the registered catalog.'
    ASSETS.mkdir(parents=True, exist_ok=True)
    with ThreadPoolExecutor(max_workers=4) as pool:
        list(pool.map(generate, (code for code in rows.values() if code != 'back_extension')))

    demos = {}
    for stable_code, code in rows.items():
        asset = 'back-extension-45' if code == 'back_extension' else code
        steps = (['Apoya los muslos en el banco y sujeta los pies.',
                  'Baja el torso doblando la cadera y mantén la espalda en posición neutra.',
                  'Sube hasta alinear el torso con las piernas.'] if code == 'back_extension' else list(CUES[FAMILY[code]]))
        demos[stable_code] = {'gif': f'assets/exercise-demos/{asset}.gif',
                              'still': f'assets/exercise-demos/{asset}.png', 'steps': steps}
    REGISTRY.write_text(
        '// Generated by scripts/generate-exercise-demos.py.\n'
        'export interface ExerciseDemo { gif: string; still: string; steps: string[] }\n\n'
        'export const EXERCISE_DEMOS: Partial<Record<string, ExerciseDemo>> = '
        + json.dumps(demos, ensure_ascii=False, indent=2) + ';\n',
        encoding='utf-8',
    )


if __name__ == '__main__':
    main()
