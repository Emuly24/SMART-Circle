/**
 * The Practical panel: what to prepare, the steps to tick off, what to look for, and the diagram that goes with it.
 * `words` helps the search find a practical by its topic. `object` is an entry of objects.js with its values.
 */
export const PRACTICALS = [
    {
        subject: 'Chemistry', name: 'Acid and base titration', words: 'acids bases salts neutralisation volumetric analysis mole concentration', object: ['titration', {}],
        needs: ['burette, pipette and pipette filler', 'conical flask, white tile, funnel', 'acid of known concentration, alkali, indicator'],
        steps: ['Rinse the burette with the acid and the pipette with the alkali.', 'Fill the burette with acid, take the funnel out and write down the reading.', 'Measure 25.0 cm³ of alkali into the conical flask with the pipette.', 'Add two or three drops of indicator and stand the flask on the white tile.', 'Run in acid while you swirl the flask; near the end add it drop by drop.', 'Stop at the first lasting change of colour and read the burette.', 'Repeat until two results are within 0.1 cm³ and take their average.'],
        safe: 'Wear eye protection. Never suck a pipette by mouth.', see: 'Phenolphthalein turns from pink to colourless when all the alkali is used up.',
    },
    {
        subject: 'Chemistry', name: 'Electrolysis of copper(II) sulfate', words: 'electrolysis electrochemistry ions electrodes redox', object: ['electrolysis', {}],
        needs: ['beaker, two carbon rods, d.c. supply (3 to 6 V), wires and clips', 'copper(II) sulfate solution'],
        steps: ['Pour copper(II) sulfate solution into the beaker.', 'Stand the two carbon rods in it without letting them touch.', 'Connect the rods to the d.c. supply and mark which is positive.', 'Switch on for five to ten minutes and watch both rods.', 'Switch off, lift out the rods and compare them.', 'Compare the colour of the solution with a fresh sample.'],
        safe: 'Do not touch the clips while the supply is on. Copper(II) sulfate is harmful: wash your hands.', see: 'Brown copper covers the cathode, bubbles of oxygen form at the anode, and the blue slowly fades.',
    },
    {
        subject: 'Chemistry', name: 'Flame tests', words: 'qualitative analysis metal ions cations salts', object: ['flametest', {}],
        needs: ['clean nichrome wire loop, Bunsen burner or spirit burner', 'salts of different metals', 'dilute hydrochloric acid for cleaning'],
        steps: ['Dip the loop in acid and hold it in the flame until it gives no colour.', 'Dip the clean loop in acid and then in the salt.', 'Hold it at the edge of a blue flame.', 'Write down the colour you see first.', 'Clean the loop again before the next salt.'],
        safe: 'Wear eye protection, tie back long hair and keep salts away from your mouth.', see: 'Sodium gives golden yellow, potassium lilac, calcium brick red and copper blue-green.',
    },
    {
        subject: 'Chemistry', name: 'Testing for metal ions with sodium hydroxide', words: 'qualitative analysis cations precipitate salts', object: ['testtubes', {}],
        needs: ['test tubes in a rack, droppers', 'solutions of iron(II), iron(III) and copper(II) salts', 'dilute sodium hydroxide'],
        steps: ['Put about 2 cm³ of each solution into its own test tube.', 'Add sodium hydroxide a drop at a time and shake gently.', 'Write down the colour of each solid that forms.', 'Add more sodium hydroxide and see whether the solid dissolves.'],
        safe: 'Sodium hydroxide burns the skin and eyes: wear eye protection and rinse splashes at once.', see: 'Iron(II) gives a dirty green solid, iron(III) red-brown, and copper(II) blue.',
    },
    {
        subject: 'Chemistry', name: 'Preparing and testing hydrogen', words: 'gases reactivity metals acids preparation', object: ['gasprep', {}],
        needs: ['flask with a two-hole stopper, thistle funnel, delivery tube', 'trough, beehive shelf, gas jars', 'zinc, dilute hydrochloric acid, wooden splint'],
        steps: ['Put the zinc into the flask and close it with the stopper.', 'Fill a gas jar with water and stand it upside down in the trough.', 'Pour acid down the funnel until its end is covered.', 'Let the first bubbles escape: they are mostly air.', 'Collect the gas in the jar and close the jar under water.', 'Hold a burning splint at the mouth of a test tube of the gas.'],
        safe: 'Hydrogen explodes with air. Keep flames away from the flask and test only a small tube.', see: 'The gas burns with a squeaky pop.',
    },
    {
        subject: 'Chemistry', name: 'Separating sand and salt', words: 'mixtures separation filtration evaporation solution', object: ['filtration', {}],
        needs: ['beaker, glass rod, funnel, filter paper, conical flask', 'mixture of sand and salt, warm water'],
        steps: ['Stir the mixture into warm water until the salt has dissolved.', 'Fold the filter paper into a cone and put it in the funnel.', 'Pour the mixture down the glass rod into the paper, never above its edge.', 'Rinse the sand in the paper with a little water.', 'Heat the filtrate gently until crystals begin to form, then let it cool.'],
        safe: 'Hot salt solution spits: take the heat away before it is dry.', see: 'Sand stays in the paper; the clear filtrate leaves salt crystals behind.',
    },
    {
        subject: 'Chemistry', name: 'Distilling salt water', words: 'mixtures separation distillation boiling point condensation', object: ['distillation', {}],
        needs: ['flask with side arm, thermometer, condenser, beaker', 'salt solution, a few boiling chips'],
        steps: ['Pour salt solution into the flask and add boiling chips.', 'Fit the thermometer with its bulb level with the side arm.', 'Let cold water into the condenser at the bottom and out at the top.', 'Heat until the solution boils gently.', 'Read the thermometer while the drops come over.', 'Stop before the flask is dry.'],
        safe: 'Glass stays hot for long. Never heat a closed flask.', see: 'Pure water collects at 100 °C at sea level, a little lower in the highlands; the salt stays in the flask.',
    },
    {
        subject: 'Chemistry', name: 'Growing copper(II) sulfate crystals', words: 'salts preparation crystallisation solubility', object: ['crystallisation', {}],
        needs: ['evaporating dish, beaker for a water bath, tripod and gauze', 'copper(II) sulfate solution, filter paper'],
        steps: ['Pour the solution into the evaporating dish.', 'Heat it over the water bath until crystals form on a cold glass rod.', 'Take the dish off and leave it to cool slowly.', 'Pour off the liquid that is left.', 'Dry the crystals between two sheets of filter paper.'],
        safe: 'Copper(II) sulfate is harmful: wear eye protection and wash your hands.', see: 'Blue crystals grow; the slower the cooling, the larger they are.',
    },
    {
        subject: 'Chemistry', name: 'Colours in ink', words: 'mixtures separation chromatography dyes', object: ['chromatography', {}],
        needs: ['strip of filter paper, pencil, beaker', 'inks or leaf colours, water or spirit'],
        steps: ['Draw a pencil line 2 cm from the end of the paper.', 'Put a small spot of each ink on the line and let it dry.', 'Hang the paper in the beaker with the solvent below the line.', 'Take it out when the solvent is near the top, and mark how far it came.', 'Measure how far each colour moved and work out R_f.'],
        safe: 'Spirit burns easily: no flames in the room.', see: 'Black ink splits into several colours. The pencil line stays, because pencil does not dissolve.',
    },
    {
        subject: 'Physics', name: 'Ohm’s law', words: 'current voltage resistance electricity circuit', object: ['circuit', { resistors: '4', answers: false }],
        needs: ['two or more cells, switch, resistor, wires', 'ammeter, voltmeter'],
        steps: ['Connect cell, switch, ammeter and resistor in one loop.', 'Connect the voltmeter across the resistor.', 'Close the switch, read both meters and open the switch again.', 'Repeat with two, three and four cells.', 'Plot voltage against current.', 'Find the gradient of the line.'],
        safe: 'Open the switch between readings, so that the resistor stays cool.', see: 'The points lie on a straight line through zero; its gradient is the resistance.',
    },
    {
        subject: 'Physics', name: 'Lamps in series and in parallel', words: 'electricity circuit current voltage brightness', object: ['circuit', { kind: 'parallel', part: 'lamp', resistors: '3, 3' }],
        needs: ['two equal lamps, two cells, switch, wires', 'ammeter'],
        steps: ['Connect the two lamps one after the other and look how bright they are.', 'Unscrew one lamp and see what happens to the other.', 'Now connect the lamps side by side.', 'Compare the brightness and unscrew one lamp again.', 'Read the ammeter in both circuits.'],
        safe: 'Use cells only, never the mains.', see: 'In parallel the lamps are brighter, more current flows, and one lamp stays on without the other.',
    },
    {
        subject: 'Physics', name: 'Focal length of a convex lens', words: 'light optics lens image magnification', object: ['rays', {}],
        needs: ['convex lens in a holder, metre rule', 'candle or lamp, white screen'],
        steps: ['Point the lens at something far away and move the screen until the image is sharp: that distance is about f.', 'Put the candle further than 2f from the lens.', 'Move the screen until the image is sharp.', 'Measure the object distance u and the image distance v.', 'Repeat with other distances.', 'Work out 1/f = 1/u + 1/v each time and take the average.'],
        safe: 'Never look at the sun through a lens.', see: 'The image is upside down. It grows as the candle comes nearer to F.',
    },
    {
        subject: 'Physics', name: 'Motion of a trolley', words: 'speed velocity acceleration motion graph mechanics', object: ['motiongraph', { points: '0, 0\n1, 0.6\n2, 1.2\n3, 1.8', answers: false }],
        needs: ['trolley, sloping board, metre rule', 'stopwatch or ticker timer'],
        steps: ['Mark the board every 20 cm.', 'Let the trolley go from rest at the top.', 'Measure the time to each mark, three times each.', 'Work out the speed at each moment.', 'Plot velocity against time.', 'Find the gradient and the area under the line.'],
        safe: 'Put something soft at the end of the board.', see: 'The line is straight: the acceleration stays the same. The area is the distance.',
    },
    {
        subject: 'Physics', name: 'Friction on a block', words: 'forces friction equilibrium newton', object: ['freebody', { ground: true, name: 'block' }],
        needs: ['wooden block with a hook, spring balance', 'some equal masses, different surfaces'],
        steps: ['Weigh the block with the spring balance.', 'Pull it along the table at a steady speed and read the balance.', 'Put a mass on the block and repeat.', 'Repeat on another surface.', 'Plot friction against weight.'],
        safe: 'Keep feet away from falling masses.', see: 'At steady speed the pull equals the friction. Friction grows with the weight and with rough surfaces.',
    },
    {
        subject: 'Biology', name: 'Food tests', words: 'nutrition carbohydrates starch reducing sugar protein food', object: ['testtubes', { tubes: 'starch + iodine | black | blue-black\nsugar + Benedict | orange | orange precipitate\nprotein + Biuret | purple | purple' }],
        needs: ['test tubes in a rack, water bath, droppers', 'iodine solution, Benedict’s solution, Biuret solution', 'food samples in water'],
        steps: ['Crush each food and shake it with water.', 'Starch: add a few drops of iodine solution.', 'Reducing sugar: add Benedict’s solution and warm in the water bath for five minutes.', 'Protein: add Biuret solution and shake gently.', 'Make a table of foods and results.'],
        safe: 'Do not eat the samples. Biuret solution burns: wear eye protection.', see: 'Starch turns blue-black, sugar orange to brick red, protein purple.',
    },
    {
        subject: 'Biology', name: 'Testing a leaf for starch', words: 'photosynthesis leaf chlorophyll light plant', object: ['testtubes', { tubes: 'leaf in spirit | green | chlorophyll comes out\nleaf + iodine | black | blue-black: starch', rack: false }],
        needs: ['leaf from a plant that stood in the sun', 'beaker of hot water, test tube with spirit', 'white tile, iodine solution'],
        steps: ['Dip the leaf in boiling water for half a minute.', 'Put out every flame.', 'Stand the leaf in a tube of spirit in the hot water until it is pale.', 'Rinse the leaf in warm water to make it soft.', 'Spread it on the tile and drop iodine solution on it.', 'Do the same with a leaf kept in the dark for two days.'],
        safe: 'Spirit burns easily: heat it only in hot water, with no flame in the room.', see: 'The leaf from the light turns blue-black; the one from the dark stays brown.',
    },
    {
        subject: 'Agriculture', name: 'What the soil is made of', words: 'soil texture sand silt clay humus composition', object: ['testtubes', { tubes: 'soil in water | brown | sand at the bottom\nafter one day | yellow | clear layers', rack: false }],
        needs: ['clear jar or bottle with a lid, ruler', 'dry garden soil, water'],
        steps: ['Fill a third of the jar with crushed dry soil.', 'Add water until the jar is nearly full and close it.', 'Shake hard for two minutes and stand it still.', 'Mark the top of the sand after one minute.', 'Mark the silt after two hours and the clay after a day.', 'Measure each layer and work out its share.'],
        safe: 'Wash your hands after touching soil.', see: 'Sand settles first, then silt, then clay. Humus floats.',
    },
    {
        subject: 'Agriculture', name: 'Soil pH', words: 'soil acidity lime fertility liming', object: ['testtubes', { tubes: 'acid soil | orange | pH 5\nneutral soil | green | pH 7\nalkaline soil | blue | pH 8' }],
        needs: ['test tubes in a rack, spatula', 'soil samples, clean water', 'universal indicator and colour chart'],
        steps: ['Put a spatula of soil in a test tube.', 'Add clean water to half, close and shake.', 'Let the soil settle, or filter it.', 'Add a few drops of universal indicator to the clear part.', 'Compare the colour with the chart.', 'Decide whether the field needs lime.'],
        safe: 'Wash your hands after touching soil and indicator.', see: 'Orange means acid, green neutral, blue alkaline. Most crops, maize too, grow best near pH 5.5 to 7.',
    },
    {
        subject: 'Agriculture', name: 'Germination test', words: 'seed viability germination planting maize crop', object: null,
        needs: ['100 seeds, or 50 if seed is scarce', 'damp cloth or newspaper, plate'],
        steps: ['Pick the seeds at random from the bag.', 'Lay them in rows on a damp cloth and roll it up.', 'Keep it warm and damp, never soaking.', 'Count the seeds that have sprouted after five to seven days.', 'Work out the percentage: sprouted ÷ planted × 100.', 'Decide how many seeds to put in each planting hole.'],
        safe: 'Treated seed is poisonous: wash your hands and never eat it.', see: 'Good seed gives 85% or more. With less, plant more seeds in each hole or change the seed.',
    },
];
