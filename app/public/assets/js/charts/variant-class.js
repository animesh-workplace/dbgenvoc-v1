/**
 * Generalized Variant Classification bar chart renderer for Indian OSCC, TCGA, and Journal cohorts.
 * Replaces:
 *   - d3_variant_classification_coding_non_coding_updated.js
 *   - d3_disease_variant_class_coding_updated_new.js
 *   - d3_disease_variant_class_noncoding_updated_new.js
 *   - d3_jr_variant_class_coding_updated_new.js
 *   - d3_jr_variant_class_noncoding_updated_new.js
 */
var DB_GENVOC_CODING_CLASSES = [
  'In_Frame_Ins',
  'De_novo_Start_OutOfFrame',
  'Missense_Mutation',
  'Silent',
  'Nonsense_Mutation',
  'Splice_Site',
  'De_novo_Start_InFrame',
  'Frame_Shift_Del',
  'Nonstop_Mutation',
  'Frame_Shift_Ins',
  'Start_Codon_SNP',
  'In_Frame_Del',
  'Start_Codon_Del',
  'Stop_Codon_Ins',
  'Stop_Codon_Del',
  'Start_Codon_Ins'
];

var DB_GENVOC_NON_CODING_CLASSES = [
  'IGR',
  'Intron',
  "3'UTR",
  "5'Flank",
  "5'UTR",
  'ncRNA'
];

function buildVariantClassDiagonal(rows, genesName) {
  return _.map(rows, function(_row, i) {
    var copy = _.cloneDeep(rows);
    for (var j = 0; j < rows.length; j++) {
      if (i !== j) {
        for (var k = 0; k < genesName.length; k++) {
          copy[j][genesName[k]] = 0;
        }
      }
    }
    return copy;
  });
}

function buildVariantClassSortedGenes(arr, keys) {
  return _.map(keys, function(cls) {
    return _.orderBy(
      _.map(
        _.groupBy(
          _.map(
            _.map(arr.variant_class, function(d, i) { return d == cls ? i : ''; }).filter(String),
            function(d) { return arr.gene[d]; }
          )
        ),
        function(d) { return { gene: d[0], count: d.length }; }
      ),
      'count',
      'desc'
    );
  });
}

function formatVariantClassLabel(name) {
  return name.replace(/_/g, ' ').replace(/Mutation/g, '');
}

function makeVariantClassTipHtml(labels, stackValue, sortedGeneName, totalCount) {
  return function(d, i) {
    var content =
      "<span style='margin-left: 2.5px;'><b>" +
      labels[i].replace(/_/g, ' ') +
      '</b></span><br>';
    var xx0 = _.map(stackValue[i], function(a) { return a[i][0]; });
    var xx1 = _.map(stackValue[i], function(a) { return a[i][1]; });
    var tooltipGenes = _.map(sortedGeneName[i], function(g) { return g.gene; });
    var matchIdx = _.intersection(
      _.map(xx1, function(a, b) { return a === d[1] ? b : ''; }),
      _.map(xx0, function(a, b) { return a === d[0] ? b : ''; })
    ).filter(String);
    content +=
      '<table style="margin-top: 2.5px;">' +
      '<tr><td>&nbsp;Gene Name: </td><td style="text-align: center"> &nbsp;' +
      tooltipGenes[matchIdx] +
      '</td></tr>' +
      '<tr><td>&nbsp;Count: </td><td style="text-align: center"> &nbsp;' +
      (d[1] - d[0]) +
      '</td></tr>' +
      '<tr><td>&nbsp;Total Count: </td><td style="text-align: center"> &nbsp;' +
      totalCount +
      '</td></tr></table>';
    return content;
  };
}

/**
 * Indian OSCC dual coding / non-coding Variant Classification chart.
 */
function renderIndianVariantClassChart(arr) {
  var totalEntries = arr.variant_class.length;
  var variantClassData = _.orderBy(
    _.values(_.groupBy(arr.variant_class)).map(function(d) {
      return { name: d[0], count: d.length };
    }),
    'count',
    'desc'
  );
  var genesName = _.uniq(_.map(arr.gene, function(d) { return d; }));
  var frequencyColorScheme = buildGeneColorScheme(arr.gene, totalEntries);
  var allClasses = _.concat(DB_GENVOC_CODING_CLASSES, DB_GENVOC_NON_CODING_CLASSES);

  var diffCoding = [];
  var diffNonCoding = [];
  var uniqCoding = [];
  var uniqNonCoding = [];

  for (var i = 0; i < genesName.length; i++) {
    var geneClasses = _.map(
      _.map(arr.gene, function(e, z) { return e == genesName[i] ? z : ''; }).filter(String),
      function(p) { return arr.variant_class[p]; }
    );
    var counts = _.assign.apply(
      _,
      [{}].concat(
        _.map(_.groupBy(geneClasses), function(d) {
          var obj = {};
          obj[d[0]] = d.length;
          return obj;
        })
      )
    );
    _.forEach(allClasses, function(cls) {
      if (typeof counts[cls] === 'undefined') counts[cls] = 0;
    });

    var codingPick = _.pickBy(_.pick(counts, DB_GENVOC_CODING_CLASSES), function(v) { return v > 0; });
    var nonCodingPick = _.pickBy(_.pick(counts, DB_GENVOC_NON_CODING_CLASSES), function(v) { return v > 0; });
    diffCoding[i] = codingPick;
    diffNonCoding[i] = nonCodingPick;
    uniqCoding = _.concat(uniqCoding, _.keys(codingPick));
    uniqNonCoding = _.concat(uniqNonCoding, _.keys(nonCodingPick));
  }

  uniqCoding = _.uniq(uniqCoding.filter(String));
  uniqNonCoding = _.uniq(uniqNonCoding.filter(String));

  function orderKeysByFreq(keys) {
    var indices = _.map(variantClassData, function(d, idx) {
      return keys.indexOf(d.name) !== -1 ? idx : -1;
    }).filter(function(idx) { return idx !== -1; });
    return {
      keys: _.map(indices, function(idx) { return variantClassData[idx].name; }),
      maxCount: indices.length > 0 ? variantClassData[indices[0]].count : 0
    };
  }

  var orderedCoding = orderKeysByFreq(uniqCoding);
  var orderedNonCoding = orderKeysByFreq(uniqNonCoding);
  var hasBoth = !_.isEmpty(orderedCoding.keys) && !_.isEmpty(orderedNonCoding.keys);

  function renderPanel(keys, diffPerGene, maxCount, panelConfig) {
    if (_.isEmpty(keys)) return;

    _.forEach(diffPerGene, function(row) {
      _.forEach(keys, function(k) {
        if (typeof row[k] === 'undefined') row[k] = 0;
      });
    });

    var diff2 = _.map(keys, function(k) {
      var row = {};
      _.forEach(genesName, function(gene, idx) {
        row[gene] = diffPerGene[idx][k];
      });
      return row;
    });
    var diff3 = buildVariantClassDiagonal(diff2, genesName);
    var sortedGeneName = buildVariantClassSortedGenes(arr, keys);
    var labels = _.map(keys, formatVariantClassLabel);

    var Margin = { top: 30, right: 20, bottom: 35, left: 100 };
    var svgHeight = hasBoth ? 216 : 432;
    var InnerWidth = 432 - Margin.left - Margin.right;
    var InnerHeight = svgHeight - Margin.top - Margin.bottom;

    var usePadding = labels.length <= panelConfig.padThreshold;
    var countExtraText = 0;
    var domainLabels = labels;
    if (usePadding) {
      countExtraText = Math.max(0, labels.length % 2 === 0 ? 6 - labels.length : 5 - labels.length);
      var randomText = _.map(Array(countExtraText), function(_d, idx) { return 'random_' + idx; });
      var padLeft = _.floor(countExtraText / 2);
      var padRight = _.ceil(countExtraText / 2);
      domainLabels = _.concat(
        _.map(Array(padLeft), function(_d, idx) { return randomText[idx]; }),
        labels,
        _.map(Array(padRight), function(_d, idx) { return randomText[idx + padLeft]; })
      );
    }

    var xToPer = d3.scaleLinear().domain([0, Math.max(1, totalEntries)]).range([0, 100]);
    var xPerToAxis = d3
      .scaleLinear()
      .domain([0, Math.max(10, Math.ceil(xToPer(maxCount) / 10) * 10)])
      .rangeRound([0, InnerWidth]);
    var yAxis = d3.scaleBand().domain(domainLabels).rangeRound([0, InnerHeight]).padding(0.1);
    var yWidth = d3
      .scaleLinear()
      .domain([0, domainLabels.length + (hasBoth ? 9 : 0.5)])
      .rangeRound([0, InnerWidth]);

    var svg = d3
      .select('#graph_for_new_variant_class')
      .append('svg')
      .attr('preserveAspectRatio', 'xMinYMin meet')
      .attr('viewBox', '0 0 432 ' + svgHeight)
      .attr('id', panelConfig.svgId)
      .append('g')
      .attr('transform', 'translate(' + Margin.left + ', ' + Margin.top + ')');

    svg
      .append('text')
      .attr('x', InnerWidth / 2 - 30)
      .attr('y', -Margin.top / 2)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 18px times')
      .text(panelConfig.title);

    svg
      .append('text')
      .attr('x', InnerWidth / 2 - 30)
      .attr('y', InnerHeight + Margin.bottom / 2 + 10)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 15px times')
      .text('% →');

    var stackValue = [];
    for (var ii = 0; ii < diff2.length; ii++) {
      var sortedGenesList = _.map(sortedGeneName[ii], function(d) { return d.gene; });
      stackValue[ii] = d3.stack().keys(sortedGenesList)(diff3[ii]);

      var tip = d3
        .tip()
        .attr('class', 'd3-tip')
        .direction('e')
        .offset([0, 20])
        .html(makeVariantClassTipHtml(labels, stackValue, sortedGeneName, totalEntries));
      svg.call(tip);

      var group = svg.append('g');
      var series = group.selectAll('g').data(stackValue[ii]).enter().append('g');
      if (genesName.length > 1) {
        series.style('fill', function(_d, idx) {
          return frequencyColorScheme[sortedGenesList[idx]];
        });
      }

      var rects = series
        .selectAll('rect')
        .data(function(d) { return d; })
        .enter()
        .append('rect')
        .attr('height', yWidth(1))
        .attr('x', function(d) { return xPerToAxis(xToPer(d[0])); })
        .attr('y', yAxis(labels[ii]))
        .on('mouseover', tip.show)
        .on('mouseout', tip.hide)
        .attr('width', 0);

      if (genesName.length <= 1) {
        rects.style('fill', function(_d, idx) { return d3.schemeCategory10[idx % 10]; });
      }

      rects
        .transition()
        .delay(100)
        .duration(1000)
        .ease(d3.easePolyOut)
        .attr('width', function(d) {
          return xPerToAxis(xToPer(d[1])) - xPerToAxis(xToPer(d[0]));
        });
    }

    svg
      .append('g')
      .style('font', '13px times')
      .call(d3.axisLeft(yAxis).tickFormat(function(d) { return /random_/.test(d) ? '' : d; }));

    if (usePadding) {
      $('#' + panelConfig.svgId + ' .tick line').hide();
      var offset = _.floor(countExtraText / 2);
      _.forEach(Array(labels.length), function(_d, idx) {
        $($('#' + panelConfig.svgId + ' .tick line')[idx + offset]).show();
      });
    }

    svg
      .append('g')
      .attr('transform', 'translate(0, ' + InnerHeight + ')')
      .style('font', '13px times')
      .call(d3.axisBottom(xPerToAxis));
  }

  renderPanel(orderedCoding.keys, diffCoding, orderedCoding.maxCount, {
    svgId: 'coding',
    title: 'Variant Classification Coding',
    padThreshold: 4
  });

  renderPanel(orderedNonCoding.keys, diffNonCoding, orderedNonCoding.maxCount, {
    svgId: 'non_coding',
    title: 'Variant Classification Non-Coding',
    padThreshold: 3
  });
}

/**
 * TCGA ('disease') and Peer-reviewed Journal ('jr') Variant Classification chart
 * for either 'coding' or 'noncoding' regions.
 */
function renderCohortVariantClassChart(arr, options) {
  var selector = options.selector;
  var region = options.region || 'coding';
  var svgIdPrefix = options.svgIdPrefix || ('cohort_variant_class_' + region);
  var titlePrefix =
    region === 'noncoding' ? 'Variant Class Non-Coding' : 'Variant Class Coding';
  var allowedClasses =
    region === 'noncoding' ? DB_GENVOC_NON_CODING_CLASSES : DB_GENVOC_CODING_CLASSES;

  var totalEntries = arr.variant_type.length;
  var frequencyColorScheme = buildGeneColorScheme(arr.gene, totalEntries);
  var genesName = _.uniq(_.map(arr.gene, function(d) { return d; }));
  var variantClassData = _.orderBy(
    _.values(_.groupBy(arr.variant_class)).map(function(d) {
      return { name: d[0], count: d.length };
    }),
    'count',
    'desc'
  );
  var actualClassNames = _.map(variantClassData, function(d) { return d.name; });
  var rawClassNames = _.intersection(actualClassNames, allowedClasses);
  if (_.isEmpty(rawClassNames)) return 'empty';

  var diseaseName = _.sortBy(_.uniq(arr.disease));
  var diseaseData = _.orderBy(
    _.map(_.groupBy(arr.disease), function(d) { return { name: d[0], count: d.length }; }),
    'name',
    'asc'
  );

  var classLocations = _.map(rawClassNames, function(cls) {
    return _.map(arr.variant_class, function(d, i) { return cls == d ? i : ''; }).filter(String);
  });

  var variantDiseaseClass = _.map(rawClassNames, function(_cls, k) {
    return _.map(diseaseName, function(dis) {
      var counts = _.assign.apply(
        _,
        [{}].concat(
          _.map(
            _.groupBy(
              _.map(
                _.map(classLocations[k], function(d1) {
                  return arr.disease[d1] == dis ? d1 : '';
                }).filter(String),
                function(d1) { return arr.gene[d1]; }
              )
            ),
            function(d1) {
              var obj = {};
              obj[d1[0]] = d1.length;
              return obj;
            }
          )
        )
      );
      _.forEach(genesName, function(g) {
        if (typeof counts[g] === 'undefined') counts[g] = 0;
      });
      return counts;
    });
  });

  var sortedGeneName = buildVariantClassSortedGenes(arr, rawClassNames);
  var labels = _.map(rawClassNames, formatVariantClassLabel);

  for (var z = 0; z < diseaseName.length; z++) {
    var diff2 = _.map(variantDiseaseClass, function(d) { return d[z]; });
    var diff3 = buildVariantClassDiagonal(diff2, genesName);
    var totalCount = diseaseData[z].count;
    var maxSum = _.max(_.map(diff2, function(d) { return _.sum(_.values(d)); })) || 0;
    var svgId = svgIdPrefix + '_' + z;
    var chartTitle = titlePrefix + ' (' + diseaseName[z] + ')';

    if (labels.length <= 4) {
      var count = labels.length;
      var countExtraText = Math.max(0, count % 2 === 0 ? 6 - count : 5 - count);
      var randomText = _.map(Array(countExtraText), function(_d, i) { return 'random_' + i; });
      var padLeft = _.floor(countExtraText / 2);
      var padRight = _.ceil(countExtraText / 2);
      var forXAxisText = _.concat(
        _.map(Array(padLeft), function(_d, i) { return randomText[i]; }),
        labels,
        _.map(Array(padRight), function(_d, i) { return randomText[i + padLeft]; })
      );

      var MarginV = { top: 30, right: 20, bottom: 40, left: 50 };
      var InnerWidthV = 432 - MarginV.left - MarginV.right;
      var InnerHeightV = 216 - MarginV.top - MarginV.bottom;

      var yToPer = d3.scaleLinear().domain([0, Math.max(1, totalCount)]).range([0, 100]);
      var yPerToAxis = d3
        .scaleLinear()
        .domain([0, Math.max(10, Math.ceil(yToPer(maxSum) / 10) * 10)])
        .rangeRound([InnerHeightV, 0]);
      var xAxis = d3.scaleBand().domain(forXAxisText).rangeRound([0, InnerWidthV]).padding(0.1);
      var xHeight = d3.scaleLinear().domain([0, forXAxisText.length + 0.5]).rangeRound([0, InnerWidthV]);

      var svgV = d3
        .select(selector)
        .append('svg')
        .attr('preserveAspectRatio', 'xMinYMin meet')
        .attr('viewBox', '0 0 432 216')
        .attr('id', svgId)
        .append('g')
        .attr('transform', 'translate(' + MarginV.left + ', ' + MarginV.top + ')');

      svgV
        .append('text')
        .attr('x', InnerWidthV / 2)
        .attr('y', -MarginV.top / 2)
        .attr('text-anchor', 'middle')
        .style('font', 'bold 18px times')
        .text(chartTitle);

      svgV
        .append('text')
        .attr('x', -MarginV.left / 2 - 10)
        .attr('y', InnerHeightV / 2)
        .attr('text-anchor', 'middle')
        .style('font', 'bold 15px times')
        .text('% ↑');

      var stackValueV = [];
      for (var ii = 0; ii < diff2.length; ii++) {
        var sortedGenesV = _.map(sortedGeneName[ii], function(d) { return d.gene; });
        stackValueV[ii] = d3.stack().keys(sortedGenesV)(diff3[ii]);

        var tipV = d3
          .tip()
          .attr('class', 'd3-tip')
          .direction('n')
          .offset([-10, 0])
          .html(makeVariantClassTipHtml(labels, stackValueV, sortedGeneName, totalCount));
        svgV.call(tipV);

        var groupV = svgV.append('g');
        var seriesV = groupV.selectAll('g').data(stackValueV[ii]).enter().append('g');
        if (genesName.length > 1) {
          seriesV.style('fill', function(_d, i) { return frequencyColorScheme[sortedGenesV[i]]; });
        }

        var rectsV = seriesV
          .selectAll('rect')
          .data(function(d) { return d; })
          .enter()
          .append('rect')
          .attr('width', xHeight(1))
          .attr('x', xAxis(labels[ii]))
          .on('mouseover', tipV.show)
          .on('mouseout', tipV.hide)
          .attr('y', yPerToAxis(0))
          .attr('height', 0);

        if (genesName.length <= 1) {
          rectsV.style('fill', function(_d, i) { return d3.schemeCategory10[i % 10]; });
        }

        rectsV
          .transition()
          .delay(100)
          .duration(1000)
          .ease(d3.easePolyOut)
          .attr('y', function(d) { return yPerToAxis(yToPer(d[1])); })
          .attr('height', function(d) {
            return yPerToAxis(yToPer(d[0])) - yPerToAxis(yToPer(d[1]));
          });
      }

      svgV
        .append('g')
        .attr('transform', 'translate(0, ' + InnerHeightV + ')')
        .style('font', '13px times')
        .call(d3.axisBottom(xAxis).tickFormat(function(d) { return /random_/.test(d) ? '' : d; }));

      $('#' + svgId + ' .tick line').hide();
      _.forEach(Array(count), function(_d, i) {
        $($('#' + svgId + ' .tick line')[i + padLeft]).show();
      });

      svgV
        .append('g')
        .style('font', '13px times')
        .call(d3.axisLeft(yPerToAxis).tickFormat(function(d, i) { return i % 2 === 0 ? d : ''; }));
    } else {
      var MarginH = { top: 40, right: 40, bottom: 50, left: 100 };
      var InnerWidthH = 432 - MarginH.left - MarginH.right;
      var InnerHeightH = 216 - MarginH.top - MarginH.bottom;

      var xToPer = d3.scaleLinear().domain([0, Math.max(1, totalCount)]).range([0, 100]);
      var xPerToAxis = d3
        .scaleLinear()
        .domain([0, Math.max(10, Math.ceil(xToPer(maxSum) / 10) * 10)])
        .rangeRound([0, InnerWidthH]);
      var yAxisH = d3.scaleBand().domain(labels).rangeRound([0, InnerHeightH]).padding(0.1);
      var yWidthH = d3.scaleLinear().domain([0, labels.length + 1.5]).rangeRound([0, InnerHeightH]);

      var svgH = d3
        .select(selector)
        .append('svg')
        .attr('preserveAspectRatio', 'xMinYMin meet')
        .attr('viewBox', '0 0 432 216')
        .attr('id', svgId)
        .append('g')
        .attr('transform', 'translate(' + MarginH.left + ', ' + MarginH.top + ')');

      svgH
        .append('text')
        .attr('x', InnerWidthH / 2 - 30)
        .attr('y', -MarginH.top / 2)
        .attr('text-anchor', 'middle')
        .style('font', 'bold 18px times')
        .text(chartTitle);

      svgH
        .append('text')
        .attr('x', InnerWidthH / 2 - 30)
        .attr('y', InnerHeightH + MarginH.bottom / 2 + 10)
        .attr('text-anchor', 'middle')
        .style('font', 'bold 15px times')
        .text('% →');

      var stackValueH = [];
      for (var jj = 0; jj < diff2.length; jj++) {
        var sortedGenesH = _.map(sortedGeneName[jj], function(d) { return d.gene; });
        stackValueH[jj] = d3.stack().keys(sortedGenesH)(diff3[jj]);

        var tipH = d3
          .tip()
          .attr('class', 'd3-tip')
          .direction('e')
          .offset([0, 20])
          .html(makeVariantClassTipHtml(labels, stackValueH, sortedGeneName, totalCount));
        svgH.call(tipH);

        var groupH = svgH.append('g');
        var seriesH = groupH.selectAll('g').data(stackValueH[jj]).enter().append('g');
        if (genesName.length > 1) {
          seriesH.style('fill', function(_d, i) { return frequencyColorScheme[sortedGenesH[i]]; });
        }

        var rectsH = seriesH
          .selectAll('rect')
          .data(function(d) { return d; })
          .enter()
          .append('rect')
          .attr('height', yWidthH(1))
          .attr('x', function(d) { return xPerToAxis(xToPer(d[0])); })
          .attr('y', yAxisH(labels[jj]))
          .on('mouseover', tipH.show)
          .on('mouseout', tipH.hide)
          .attr('width', 0);

        if (genesName.length <= 1) {
          rectsH.style('fill', function(_d, i) { return d3.schemeCategory10[i % 10]; });
        }

        rectsH
          .transition()
          .delay(100)
          .duration(1000)
          .ease(d3.easePolyOut)
          .attr('width', function(d) {
            return xPerToAxis(xToPer(d[1])) - xPerToAxis(xToPer(d[0]));
          });
      }

      svgH
        .append('g')
        .attr('transform', 'translate(0, ' + InnerHeightH + ')')
        .style('font', '13px times')
        .call(d3.axisBottom(xPerToAxis));

      svgH
        .append('g')
        .style('font', '13px times')
        .call(d3.axisLeft(yAxisH));
    }
  }
}
