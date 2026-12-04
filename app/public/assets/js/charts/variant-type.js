/**
 * Generalized Variant Type bar chart renderer for Indian OSCC, TCGA, and Journal cohorts.
 * Replaces d3_variant_type_new_updated.js, d3_disease_variant_type_updated.js, and d3_jr_variant_type_updated.js.
 */
function renderVariantTypeChart(arr, options) {
  var selector = options.selector;
  var groupBy = options.groupBy || 'gene';
  var svgIdPrefix = options.svgIdPrefix || 'variant_type';
  var totalEntries = arr.variant_type.length;
  var frequencyColorScheme = buildGeneColorScheme(arr.gene, totalEntries);
  var genesName = _.uniq(_.map(arr.gene, function(d) { return d; }));

  var variantTypeData = _.orderBy(
    _.values(_.groupBy(arr.variant_type)).map(function(d) {
      return { name: d[0], count: d.length };
    }),
    'count',
    'desc'
  );
  var variantTypeNames = _.map(variantTypeData, function(d) { return d.name; });

  var sortedGeneName = _.map(variantTypeNames, function(vtype) {
    return _.orderBy(
      _.map(
        _.groupBy(
          _.map(
            _.map(arr.variant_type, function(d, i) { return d == vtype ? i : ''; }).filter(String),
            function(d) { return arr.gene[d]; }
          )
        ),
        function(d) { return { gene: d[0], count: d.length }; }
      ),
      'count',
      'desc'
    );
  });

  function buildDiagonalMatrix(rows) {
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

  function plotVariantTypeSvg(diff2, diff3, totalCount, title, svgHeight, svgId, maxVal) {
    var count = variantTypeNames.length;
    var countExtraText = Math.max(0, count % 2 === 0 ? 6 - count : 5 - count);
    var randomText = _.map(Array(countExtraText), function(_d, i) { return 'random_' + i; });
    var padLeft = _.floor(countExtraText / 2);
    var padRight = _.ceil(countExtraText / 2);
    var forXAxisText = _.concat(
      _.map(Array(padLeft), function(_d, i) { return randomText[i]; }),
      variantTypeNames,
      _.map(Array(padRight), function(_d, i) { return randomText[i + padLeft]; })
    );

    var Margin = { top: 30, right: 20, bottom: 40, left: 50 };
    var InnerWidth = 432 - Margin.left - Margin.right;
    var InnerHeight = svgHeight - Margin.top - Margin.bottom;

    var yToPer = d3.scaleLinear().domain([0, Math.max(1, totalCount)]).range([0, 100]);
    var yMax = Math.max(10, Math.ceil(yToPer(maxVal || 0) / 10) * 10);
    var yPerToAxis = d3.scaleLinear().domain([0, yMax]).rangeRound([InnerHeight, 0]);
    var xAxis = d3.scaleBand().domain(forXAxisText).rangeRound([0, InnerWidth]).padding(0.1);
    var xWidth = d3.scaleLinear().domain([0, forXAxisText.length + 0.5]).rangeRound([0, InnerWidth]);

    var svgEl = d3
      .select(selector)
      .append('svg')
      .attr('preserveAspectRatio', 'xMinYMin meet')
      .attr('viewBox', '0 0 432 ' + svgHeight);
    if (svgId) {
      svgEl.attr('id', svgId);
    }
    var svg = svgEl
      .append('g')
      .attr('transform', 'translate(' + Margin.left + ', ' + Margin.top + ')');

    svg
      .append('text')
      .attr('x', InnerWidth / 2)
      .attr('y', -Margin.top / 2)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 18px times')
      .text(title);

    svg
      .append('text')
      .attr('x', -Margin.left / 2 - 10)
      .attr('y', InnerHeight / 2)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 15px times')
      .text('% ↑');

    var stackValue = [];
    for (var ii = 0; ii < diff2.length; ii++) {
      var sortedGenesList = _.map(sortedGeneName[ii], function(d) { return d.gene; });
      var stack = d3.stack().keys(sortedGenesList);
      stackValue[ii] = stack(diff3[ii]);

      var tip = d3
        .tip()
        .attr('class', 'd3-tip')
        .direction('n')
        .offset([-10, 0])
        .html(function(d, i) {
          var content = "<span style='margin-left: 2.5px;'><b>" + variantTypeNames[i] + '</b></span><br>';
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
        });
      svg.call(tip);

      var group = svg.append('g');
      var series = group.selectAll('g').data(stackValue[ii]).enter().append('g');
      if (genesName.length > 1) {
        series.style('fill', function(_d, i) {
          return frequencyColorScheme[sortedGenesList[i]];
        });
      }

      var rects = series
        .selectAll('rect')
        .data(function(d) { return d; })
        .enter()
        .append('rect')
        .attr('width', xWidth(1))
        .attr('x', xAxis(variantTypeNames[ii]))
        .attr('y', yPerToAxis(0))
        .attr('height', 0)
        .on('mouseover', tip.show)
        .on('mouseout', tip.hide);

      if (genesName.length <= 1) {
        rects.style('fill', function(_d, i) {
          return d3.schemeCategory10[i % 10];
        });
      }

      rects
        .transition()
        .delay(100)
        .duration(1000)
        .ease(d3.easePolyOut)
        .attr('y', function(d) { return yPerToAxis(yToPer(d[1])); })
        .attr('height', function(d) {
          return yPerToAxis(yToPer(d[0])) - yPerToAxis(yToPer(d[1]));
        });
    }

    svg
      .append('g')
      .attr('transform', 'translate(0, ' + InnerHeight + ')')
      .style('font', '13px times')
      .call(
        d3.axisBottom(xAxis).tickFormat(function(d) {
          return /random_/.test(d) ? '' : d;
        })
      );

    var tickSelector = svgId ? '#' + svgId + ' .tick line' : selector + ' .tick line';
    $(tickSelector).hide();
    _.forEach(Array(count), function(_d, i) {
      $($(tickSelector)[i + padLeft]).show();
    });

    svg
      .append('g')
      .style('font', '13px times')
      .call(
        d3.axisLeft(yPerToAxis).tickFormat(function(d, i) {
          return i % 2 === 0 ? d : '';
        })
      );
  }

  if (groupBy === 'disease') {
    var diseaseName = _.sortBy(_.uniq(arr.disease));
    var diseaseData = _.orderBy(
      _.map(_.groupBy(arr.disease), function(d) { return { name: d[0], count: d.length }; }),
      'name',
      'asc'
    );
    var variantTypeLoc = _.map(variantTypeNames, function(vtype) {
      return _.map(arr.variant_type, function(d, i) { return vtype == d ? i : ''; }).filter(String);
    });

    var variantDiseaseType = _.map(variantTypeNames, function(_vt, k) {
      return _.map(diseaseName, function(dis) {
        var counts = _.assign.apply(
          _,
          [{}].concat(
            _.map(
              _.groupBy(
                _.map(
                  _.map(variantTypeLoc[k], function(d1) {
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

    for (var z = 0; z < diseaseName.length; z++) {
      var diff2 = _.map(variantDiseaseType, function(d) { return d[z]; });
      var diff3 = buildDiagonalMatrix(diff2);
      var maxVal = _.max(_.map(diff2, function(d) { return _.sum(_.values(d)); }));
      plotVariantTypeSvg(
        diff2,
        diff3,
        diseaseData[z].count,
        'Variant Type (' + diseaseName[z] + ')',
        216,
        svgIdPrefix + '_' + z,
        maxVal
      );
    }
  } else {
    var diffByGene = _.map(genesName, function(gene) {
      var geneTypes = _.map(
        _.map(arr.gene, function(e, z) { return e == gene ? z : ''; }).filter(String),
        function(p) { return arr.variant_type[p]; }
      );
      var counts = _.assign.apply(
        _,
        [{}].concat(
          _.map(_.groupBy(geneTypes), function(d) {
            var obj = {};
            obj[d[0]] = d.length;
            return obj;
          })
        )
      );
      _.forEach(variantTypeNames, function(vt) {
        if (typeof counts[vt] === 'undefined') counts[vt] = 0;
      });
      return counts;
    });

    var diff2Gene = _.map(variantTypeNames, function(vt) {
      var row = {};
      _.forEach(genesName, function(gene, idx) {
        row[gene] = diffByGene[idx][vt];
      });
      return row;
    });

    var diff3Gene = buildDiagonalMatrix(diff2Gene);
    var vtMax = _.max(_.map(diff2Gene, function(d) { return _.sum(_.values(d)); }));
    plotVariantTypeSvg(diff2Gene, diff3Gene, totalEntries, 'Variant Type', 432, null, vtMax);
  }
}
